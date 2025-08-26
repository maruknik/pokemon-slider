<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Image\Slider;

$sourceUrl = 'https://pokeapi.co/api/v2/pokemon?limit=10';
$slider = new Slider($sourceUrl);
$sliderHtml = $slider->render();
?>
<!doctype html>
<html lang="uk">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Слайдер Покемонів</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
  <div class="container">
    <h1 class="mb-4">Слайдер Покемонів</h1>
    <?php echo $sliderHtml; ?>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/assets/js/main.js"></script>
</body>
</html>
