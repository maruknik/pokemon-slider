<?php
declare(strict_types=1);

namespace App\Image;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

final class Slider
{
    private string $jsonSource;
    private Client $httpClient;
    private Renderer $renderer;
    private ?LoggerInterface $logger;

    public function __construct(
        string $jsonSource,
        ?Client $httpClient = null,
        ?Renderer $renderer = null,
        ?LoggerInterface $logger = null
    ) {
        $this->jsonSource = $jsonSource;
        $this->httpClient = $httpClient ?? new Client([
            'timeout' => 10.0,
            'http_errors' => false,
            'verify' => false,
            'headers' => [
                'User-Agent' => 'TestSlider/1.0',
                'Accept' => 'application/json',
            ],
        ]);
        $this->renderer = $renderer ?? new Renderer();
        $this->logger = $logger;
    }

    public function render(): string
    {
        $images = $this->fetchImages();

        if (empty($images)) {
            return $this->renderEmptyState();
        }

        $id = 'carousel_' . bin2hex(random_bytes(4));
        $indicators = [];
        $slides = [];

        foreach ($images as $index => $image) {
            $imageUrl = $this->extractImageUrl($image);
            if ($imageUrl === null) {
                continue;
            }

            $activeClass = $index === 0 ? 'active' : '';
            $indicators[] = sprintf(
                '<button type="button" data-bs-target="#%s" data-bs-slide-to="%d" class="%s" aria-current="%s" aria-label="Slide %d"></button>',
                $id,
                $index,
                $activeClass,
                $index === 0 ? 'true' : 'false',
                $index + 1
            );

            $pokemonName = $this->extractPokemonName($image);
            $imgTag = $this->renderer->renderImage($imageUrl, $pokemonName, [
                'class' => 'd-block w-100',
                'loading' => 'lazy',
            ]);

            $slides[] = sprintf(
                '<div class="carousel-item %s"> %s <div class="carousel-caption d-block w-50 text-center start-50 translate-middle-x"> <h5 class="text-white fw-bold">%s</h5> </div> </div>',
                $activeClass,
                $imgTag,
                htmlspecialchars($pokemonName, ENT_QUOTES, 'UTF-8')
            );
        }

        if (empty($slides)) {
            return $this->renderEmptyState();
        }

        $html = [];
        $html[] = sprintf('<div id="%s" class="carousel slide">', $id);
        $html[] = '<div class="carousel-indicators">' . implode('', $indicators) . '</div>';
        $html[] = '<div class="carousel-inner">' . implode('', $slides) . '</div>';
        $html[] = sprintf('<button class="carousel-control-prev" type="button" data-bs-target="#%s" data-bs-slide="prev">', $id);
        $html[] = '<span class="carousel-control-prev-icon" aria-hidden="true"></span>';
        $html[] = '<span class="visually-hidden">Previous</span>';
        $html[] = '</button>';
        $html[] = sprintf('<button class="carousel-control-next" type="button" data-bs-target="#%s" data-bs-slide="next">', $id);
        $html[] = '<span class="carousel-control-next-icon" aria-hidden="true"></span>';
        $html[] = '<span class="visually-hidden">Next</span>';
        $html[] = '</button>';
        $html[] = '</div>';

        return implode('', $html);
    }

    private function fetchImages(): array
    {
        if (filter_var($this->jsonSource, FILTER_VALIDATE_URL) === false && is_file($this->jsonSource)) {
            $content = @file_get_contents($this->jsonSource);
            if ($content === false) {
                $this->log('Failed to read local JSON file: ' . $this->jsonSource);
                return [];
            }
            $data = json_decode($content, true);
            return is_array($data) ? $data : [];
        }

        try {
            $response = $this->httpClient->request('GET', $this->jsonSource);
            $status = $response->getStatusCode();

            if ($status < 200 || $status >= 300) {
                $this->log('HTTP error status: ' . $status);
                return [];
            }

            $body = (string)$response->getBody();
            $data = json_decode($body, true);

            if (!is_array($data)) {
                $this->log('Invalid JSON received');
                return [];
            }

            if (isset($data['results']) && is_array($data['results'])) {
                return $this->fetchPokemonDetails($data['results']);
            }

            return $data;
        } catch (GuzzleException $e) {
            $this->log('HTTP request failed: ' . $e->getMessage());
            return [];
        }
    }

    private function fetchPokemonDetails(array $pokemonList): array
    {
        $pokemons = [];
        foreach ($pokemonList as $pokemon) {
            try {
                $response = $this->httpClient->request('GET', $pokemon['url']);
                if ($response->getStatusCode() === 200) {
                    $details = json_decode((string)$response->getBody(), true);
                    if (is_array($details)) {
                        $spriteUrl = $details['sprites']['front_default'] ?? '';
                        $pokemons[] = [
                            'id' => $details['id'],
                            'name' => $details['name'],
                            'download_url' => $spriteUrl,
                            'author' => 'Pokemon API'
                        ];
                    }
                }
            } catch (GuzzleException $e) {
                $this->log('Failed to fetch pokemon details: ' . $e->getMessage());
                continue;
            }
        }
        return $pokemons;
    }

    private function extractImageUrl(array $image): ?string
    {
        if (isset($image['download_url']) && is_string($image['download_url'])) {
            return $image['download_url'];
        }

        foreach (['url', 'image', 'src'] as $key) {
            if (isset($image[$key]) && is_string($image[$key])) {
                return $image[$key];
            }
        }

        return null;
    }

    private function extractPokemonName(array $image): string
    {
        if (isset($image['name']) && is_string($image['name'])) {
            return ucfirst($image['name']);
        }

        if (isset($image['author']) && is_string($image['author'])) {
            return $image['author'];
        }

        return 'Покемон';
    }

    private function renderEmptyState(): string
    {
        return '<div class="alert alert-warning" role="alert">Не вдалося завантажити зображення. Спробуйте пізніше.</div>';
    }

    private function log(string $message): void
    {
        if ($this->logger !== null) {
            $this->logger->warning($message);
            return;
        }
        error_log('[Slider] ' . $message);
    }
}
