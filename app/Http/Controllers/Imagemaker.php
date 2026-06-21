<?php

namespace App\Http\Controllers;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class Imagemaker extends Controller
{
    public function icon(string $size, string $img)
    {
        // 1. РАСПИЛИВАЕМ РАЗМЕР ИЗ URL (например, из '150x100' получаем 150 и 100)
        $dimensions = explode('x', $size);
        $width = (int) $dimensions[0];
        $height = (int) $dimensions[1];

        // 2. ОПРЕДЕЛЯЕМ ДИНАМИЧЕСКИЕ ПУТИ
        $sourcePath = public_path('images/'.$img); // Оригинал
        $targetDir = public_path('images/icons/'.$size); // Папка кэша (например: public/images/icons/150x100)
        $targetPath = $targetDir.'/'.$img; // Финальный файл кэша

        // 3. ЖЕСТКАЯ ЗАЩИТА ОТ DoS (Если оригинала нет — ничего не создаем на диске)
        if (! file_exists($sourcePath) || is_dir($sourcePath)) {
            $placeholder = public_path('images/no-image.png');
            if (file_exists($placeholder)) {
                return response()->file($placeholder);
            }
            abort(404, 'Изображение не найдено');
        }

        // Автоматически создаем папку для нового размера (например, 150x100), если её еще нет
        if (! file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // 4. НАРЕЗКА КАРТИНКИ (Intervention Image v3)
        $manager = new ImageManager(new Driver);
        $image = $manager->read($sourcePath);

        // Пропорционально вписываем в динамические размеры
        $image->scale(width: $width, height: $height);

        // Создаем динамический холст нужного размера с белым фоном
        $background = $manager->create($width, $height)->fill('ffffff');

        // Накладываем картинку ровно по центру холста
        $background->place($image, 'center');

        // Кодируем в легкий WebP (качество 85)
        $encodedWebp = $background->toWebp(85);

        // Сохраняем на диск в новую динамическую папку под именем .jpg
        $encodedWebp->save($targetPath);

        // ОТДАЕМ ПОЛЬЗОВАТЕЛЮ
        // В финальном релизе v3 мы просто превращаем объект кодировки в строку через (string)
        return response((string) $encodedWebp)
            ->header('Content-Type', 'image/webp')
            ->header('Cache-Control', 'public, max-age=31536000');

    }
}
