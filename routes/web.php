<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Imagemaker;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Добавьте этот маршрут в ваш существующий файл routes/web.php
| Здесь'600x400|320x240|120x90|80x60' регистрируются допустимые размеры картинок, 
| которые может генерировать Imagemaker
| после того, как размер зарегистрирован, вызов картинки может осуществляться 
| из шаблона blade или напрямую из hnml
| <img src="/images/icons/600x400/{{ $my_image_name }}">
| или
| <img src="/images/icons/600x400/<?php echo $my_image_name; ?>">
| или
| <img src="/images/icons/600x400/my_image_name.jpg">
|
| Допустимые форматы: .jpg,.jpeg,.png,.gif
|
*/


Route::get('/images/icons/{size}/{img}', [Imagemaker::class, 'icon'])
    ->where('img', '^[a-zA-Z0-9_\-]+\.(jpg|jpeg|png|gif)$')
    ->where('size', '600x400|320x240|120x90|80x60');
