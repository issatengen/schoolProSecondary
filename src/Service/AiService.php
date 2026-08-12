<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class AiService
{
    private HttpClientInterface $httpClient;
    private string $apiKey;
    private string $baseUrl;

    public function __construct(
        HttpClientInterface $httpClient,
        string $apiKey,
        string $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/'
    ) {
        $this->httpClient = $httpClient;
        $this->apiKey = $apiKey;
        $this->baseUrl = $baseUrl;
    }

    /**
     * Envoie un prompt à Gemini et retourne la réponse texte
     */
    public function ask(string $prompt): string
    {
        $model = 'gemini-3.6-flash';
        $result = $this->generateContent($prompt, $model);

        // Extraction du texte depuis la réponse Gemini
        return $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
    }

    /**
     * Appel direct à l'API Gemini : generateContent
     */
    public function generateContent(
        string $prompt,
        string $model = 'gemini-3.6-flash',
        float $temperature = 0.7,
        int $maxTokens = 10000,
        array $extraParams = []
    ): array {
        // Construire l'URL avec la clé API en paramètre
        $url = $this->baseUrl . 'models/' . $model . ':generateContent?key=' . $this->apiKey;

        // Corps de la requête au format Gemini
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => array_merge([
                'temperature' => $temperature,
                'maxOutputTokens' => $maxTokens,
            ], $extraParams),
        ];

        $response = $this->httpClient->request('POST', $url, [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'json' => $payload,
        ]);

        $statusCode = $response->getStatusCode();
        $content = $response->toArray(false);

        if ($statusCode !== 200) {
            $errorMsg = $content['error']['message'] ?? 'Unknown error';
            throw new \Exception('Gemini API error: ' . $errorMsg);
        }

        return $content;
    }
}