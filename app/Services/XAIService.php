<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class XAIService
{
    protected $apiKey;
    protected $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.xai.api_key');
        $this->baseUrl = config('services.xai.base_url', 'https://api.x.ai/v1');
    }

    /**
     * Envía un mensaje a la API de xAI y obtiene una respuesta
     *
     * @param string $message
     * @param array $conversationHistory
     * @return string
     */
    public function chat(string $message, array $conversationHistory = []): string
    {
        if (empty($this->apiKey)) {
            Log::error('XAI API key no configurada');
            return 'Lo siento, el servicio de chatbot no está configurado correctamente. Por favor, contacta al administrador.';
        }

        try {
            // Preparar los mensajes para la API
            $messages = [];
            
            // Agregar historial de conversación si existe
            foreach ($conversationHistory as $history) {
                $messages[] = [
                    'role' => $history['role'] ?? 'user',
                    'content' => $history['content'] ?? ''
                ];
            }
            
            // Agregar el mensaje actual
            $messages[] = [
                'role' => 'user',
                'content' => $message
            ];

            // Hacer la petición a la API de xAI
            $model = config('services.xai.model', 'grok-beta');
            $url = "{$this->baseUrl}/chat/completions";
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => 1000,
            ];

            Log::info('Enviando petición a xAI (chat)', [
                'url' => $url,
                'model' => $model,
                'has_api_key' => !empty($this->apiKey),
                'api_key_length' => strlen($this->apiKey ?? ''),
            ]);

            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Respuesta exitosa de xAI (chat)', ['data' => $data]);
                return $data['choices'][0]['message']['content'] ?? 'No se pudo obtener una respuesta del chatbot.';
            } else {
                $errorBody = $response->body();
                $errorData = $response->json();
                $statusCode = $response->status();
                
                Log::error('Error en API de xAI (chat)', [
                    'status' => $statusCode,
                    'body' => $errorBody,
                    'json' => $errorData,
                    'url' => $url,
                    'model' => $model
                ]);

                // Mensajes de error más específicos según el código de estado
                if ($statusCode === 401) {
                    return 'Error de autenticación: La API key de xAI no es válida. Por favor, verifica tu clave API en la configuración.';
                } elseif ($statusCode === 403) {
                    $errorMessage = $errorData['error'] ?? '';
                    if (strpos($errorMessage, 'credits') !== false || strpos($errorMessage, 'credits') !== false) {
                        return 'Tu cuenta de xAI no tiene créditos disponibles. Por favor, compra créditos en https://console.x.ai para usar el chatbot.';
                    }
                    return 'Error de permisos: No tienes permisos para usar la API de xAI. Verifica tu cuenta y créditos.';
                } elseif ($statusCode === 429) {
                    return 'Límite de solicitudes excedido. Por favor, espera un momento e intenta de nuevo.';
                } elseif ($statusCode === 500) {
                    return 'Error del servidor de xAI. Por favor, intenta de nuevo más tarde.';
                } else {
                    $errorMsg = $errorData['error'] ?? $errorData['message'] ?? 'Error desconocido';
                    return "Error al procesar tu mensaje: {$errorMsg}";
                }
            }
        } catch (\Exception $e) {
            Log::error('Excepción en XAIService', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 'Lo siento, ocurrió un error inesperado. Por favor, intenta de nuevo más tarde.';
        }
    }

    /**
     * Genera una respuesta con contexto del sistema
     *
     * @param string $message
     * @param string $systemContext
     * @return string
     */
    public function chatWithContext(string $message, string $systemContext = ''): string
    {
        $messages = [];
        
        if (!empty($systemContext)) {
            $messages[] = [
                'role' => 'system',
                'content' => $systemContext
            ];
        }
        
        $messages[] = [
            'role' => 'user',
            'content' => $message
        ];

        if (empty($this->apiKey)) {
            return 'Lo siento, el servicio de chatbot no está configurado correctamente.';
        }

        try {
            $model = config('services.xai.model', 'grok-beta');
            $url = "{$this->baseUrl}/chat/completions";
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => 1000,
            ];

            Log::info('Enviando petición a xAI', [
                'url' => $url,
                'model' => $model,
                'has_api_key' => !empty($this->apiKey),
                'api_key_length' => strlen($this->apiKey ?? ''),
            ]);

            $response = Http::timeout(30)->withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Respuesta exitosa de xAI', ['data' => $data]);
                return $data['choices'][0]['message']['content'] ?? 'No se pudo obtener una respuesta del chatbot.';
            } else {
                $errorBody = $response->body();
                $errorData = $response->json();
                $statusCode = $response->status();
                
                Log::error('Error en API de xAI (chatWithContext)', [
                    'status' => $statusCode,
                    'body' => $errorBody,
                    'json' => $errorData,
                    'url' => $url,
                    'model' => $model
                ]);

                // Mensajes de error más específicos según el código de estado
                if ($statusCode === 401) {
                    return 'Error de autenticación: La API key de xAI no es válida. Por favor, verifica tu clave API en la configuración.';
                } elseif ($statusCode === 403) {
                    $errorMessage = $errorData['error'] ?? '';
                    if (strpos($errorMessage, 'credits') !== false || strpos(strtolower($errorMessage), 'credit') !== false) {
                        return 'Tu cuenta de xAI no tiene créditos disponibles. Por favor, compra créditos en https://console.x.ai para usar el chatbot.';
                    }
                    return 'Error de permisos: No tienes permisos para usar la API de xAI. Verifica tu cuenta y créditos.';
                } elseif ($statusCode === 429) {
                    return 'Límite de solicitudes excedido. Por favor, espera un momento e intenta de nuevo.';
                } elseif ($statusCode === 500) {
                    return 'Error del servidor de xAI. Por favor, intenta de nuevo más tarde.';
                } else {
                    $errorMsg = $errorData['error'] ?? $errorData['message'] ?? 'Error desconocido';
                    return "Error al procesar tu mensaje: {$errorMsg}";
                }
            }
        } catch (\Exception $e) {
            Log::error('Excepción en XAIService', [
                'message' => $e->getMessage()
            ]);
            return 'Lo siento, ocurrió un error inesperado.';
        }
    }
}

