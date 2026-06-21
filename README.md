# Laravel 13 Imagemaker

Did the designer create a new website layout, and now you have to regenerate all the icons to match the new sizes?

**Imagemaker** resizes and generates your icons on the fly while keeping your original image library completely untouched. Just specify the desired dimensions directly in your HTML path:

```html
<img src="/images/icons/600x400/my_image_name.jpg">
```

[Читать на русском языке](README.ru.md)

---

The code triggers only if the image does not physically exist at the specified path yet. In that case, a new icon is generated from the original source file using the specified dimensions. The ready-made file is then physically saved to the disk and becomes immediately available via a direct static link.

### 💎 Key Benefits:
* **Instant Adaptation:** Your image database automatically adapts to any new design changes.
* **Dynamic Cache:** Subfolders with images inside `icons/` are created automatically and can be safely deleted at any time to clear the cache.
* **DDoS Protection:** Thanks to a strict whitelist of allowed sizes in the router, malicious users cannot overload your disk by generating random image sizes.

This module is designed for the **Laravel 13** framework using the modern **Intervention Image v3 (GD Driver)** library.

---

## 🎯 Concept & Problem Solving

When working with a massive amount of graphics on a website (products, galleries, users), manually cutting hundreds of thumbnails or generating all possible sizes during the original upload is highly inefficient.

**This module solves the problem as follows:**
1. **Original Sources:** Original files are uploaded to the root media folder `public/images/` once and never change.
2. **Strict Validation:** Only dimensions strictly defined by the site's design are allowed.
3. **On-the-Fly Generation:** If a folder with the required size (e.g., `600x400`) does not exist yet, Laravel intercepts the request, creates the directory, scales the image, centers it on a white canvas, converts it to the modern `WebP` format, and saves the physical file to disk.
4. **Physical Cache:** Upon subsequent requests, the web server (Nginx/Apache) will serve the image directly from the created folder as a static file, without running PHP or Laravel at all. This ensures maximum performance.

---

## 📁 Directory Structure

```text
public/
└── images/
    ├── no-image.png              # Placeholder (fallback file)
    ├── product-1.jpg             # Original image source
    └── icons/                    # Dynamic cache folder
        ├── 600x400/              # Auto-created folder for specific size
        │   └── product-1.jpg     # Generated WebP (saved under the original name)
        └── 320x240/              # Auto-created folder for specific size
            └── product-1.jpg
```

---

## 🛠️ Implementation

### 1. Routing (`routes/web.php`)

The route intercepts requests to images if the file does not physically exist on the disk yet.

```php
use App\Http\Controllers\Imagemaker;

Route::get('/images/icons/{size}/{img}', [Imagemaker::class, 'icon'])
    ->where('img', '^[a-zA-Z0-9_\-]+\.(jpg|jpeg|png|gif)$')
    ->where('size', '600x400|320x240|120x90');
```

### 2. Processing Controller (`app/Http/Controllers/Imagemaker.php`)

```php
namespace App\Http\Controllers;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class Imagemaker extends Controller
{
    public function icon(string $size, string $img)
    {
        // 1. Split size from URL (e.g., get 600 and 400 from '600x400')
        $dimensions = explode('x', $size);
        $width = (int) $dimensions[0];
        $height = (int) $dimensions[1];

        // 2. Define dynamic paths
        $sourcePath = public_path('images/'.$img); 
        $targetDir = public_path('images/icons/'.$size); 
        $targetPath = $targetDir.'/'.$img; 

        // 3. Protection: if the original is missing, serve a placeholder without creating disk clutter
        if (! file_exists($sourcePath) || is_dir($sourcePath)) {
            $placeholder = public_path('images/no-image.png');
            if (file_exists($placeholder)) {
                return response()->file($placeholder);
            }
            abort(404, 'Image not found');
        }

        // Automatically create a folder for the new size if it doesn't exist yet
        if (! file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // 4. Image resizing and optimization (Intervention Image v3)
        $manager = new ImageManager(new Driver);
        $image = $manager->read($sourcePath);

        // Scale proportionally into dynamic sizes
        $image->scale(width: $width, height: $height);

        // Create a dynamic canvas of the required size with a white background
        $background = $manager->create($width, $height)->fill('ffffff');

        // Place the image exactly in the center of the canvas
        $background->place($image, 'center');

        // Encode to lightweight WebP (quality 85)
        $encodedWebp = $background->toWebp(85);

        // Save to disk in the new dynamic folder under the original name
        $encodedWebp->save($targetPath);

        // 5. Serve to user with browser-side caching headers
        return response((string) $encodedWebp)
            ->header('Content-Type', 'image/webp')
            ->header('Cache-Control', 'public, max-age=31536000');

    }
}
```

---

## 📝 Usage in Blade Templates

Simply use a standard `<img>` tag specifying one of the allowed sizes in the router. The script will handle the rest.

**Supported source formats:** `.jpg`, `.jpeg`, `.png`, `.gif`

```html
<!-- Direct name assignment -->
<img src="/images/icons/600x400/my_image_name.jpg">

<!-- Using Blade variables -->
<img src="/images/icons/600x400/{{ $my_image_name }}">
```

---

## ⚙️ Requirements
* **PHP** >= 8.1
* **Laravel** >= 13.x
* PHP Extension **GD** or **Imagick**
* **`intervention/image`** library version `^3.0`
