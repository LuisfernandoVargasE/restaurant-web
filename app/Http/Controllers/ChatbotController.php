<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\XAIService;
use Illuminate\Support\Facades\Log;

class ChatbotController extends Controller
{
    protected $xaiService;

    public function __construct(XAIService $xaiService)
    {
        $this->middleware('auth');
        $this->xaiService = $xaiService;
    }

    /**
     * Maneja las peticiones del chatbot
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'conversation_history' => 'sometimes|array',
        ]);

        try {
            $message = $request->input('message');
            $conversationHistory = $request->input('conversation_history', []);

            // Contexto del sistema para el chatbot
            $systemContext = "Eres un asistente inteligente para un sistema de gestión de restaurante llamado 'Las Brazas'. 
            Ayudas a los usuarios con preguntas sobre:
            - Gestión de insumos e inventario
            - Recetas y platos
            - Ventas y reportes
            - Proveedores y compras
            - Movimientos de inventario
            - Categorías de productos
            
            Responde de manera amigable, profesional y útil. Si no sabes algo, admítelo honestamente.
            Mantén las respuestas concisas pero informativas.";

            // Usar el método con contexto del sistema
            $response = $this->xaiService->chatWithContext($message, $systemContext);

            return response()->json([
                'success' => true,
                'reply' => $response,
            ]);
        } catch (\Exception $e) {
            Log::error('Error en ChatbotController', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'reply' => 'Lo siento, ocurrió un error al procesar tu mensaje. Por favor, intenta de nuevo.',
            ], 500);
        }
    }
}

