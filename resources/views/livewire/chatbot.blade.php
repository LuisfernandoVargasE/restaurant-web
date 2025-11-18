<?php

use Livewire\Volt\Component;

new class extends Component {
    public $isOpen = false;
    public $messages = [];
    public $message = '';
    public $isLoading = false;

    public function mount()
    {
        // Mensaje de bienvenida
        $this->messages[] = [
            'role' => 'assistant',
            'content' => '¡Hola! Soy tu asistente inteligente. ¿En qué puedo ayudarte hoy?',
            'timestamp' => now()->format('H:i')
        ];
    }

    public function toggleChat()
    {
        $this->isOpen = !$this->isOpen;
        if ($this->isOpen) {
            $this->dispatch('chat-opened');
        }
    }

    public function sendMessage()
    {
        if (empty(trim($this->message))) {
            return;
        }

        // Agregar mensaje del usuario
        $this->messages[] = [
            'role' => 'user',
            'content' => $this->message,
            'timestamp' => now()->format('H:i')
        ];

        $userMessage = $this->message;
        $this->message = '';
        $this->isLoading = true;

        // Enviar al backend usando JavaScript
        $escapedMessage = addslashes($userMessage);
        $this->js("
            fetch('/chatbot/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').content
                },
                body: JSON.stringify({ message: " . json_encode($userMessage) . " })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    \$wire.receiveMessage(data.reply);
                } else {
                    \$wire.receiveMessage('Lo siento, hubo un error al procesar tu mensaje.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                \$wire.receiveMessage('Lo siento, ocurrió un error. Por favor, intenta de nuevo.');
            });
        ");
    }

    public function receiveMessage($reply)
    {
        $this->isLoading = false;
        $this->messages[] = [
            'role' => 'assistant',
            'content' => $reply,
            'timestamp' => now()->format('H:i')
        ];
        
        // Scroll automático
        $this->js("
            setTimeout(() => {
                const messagesContainer = document.getElementById('chatbot-messages');
                if (messagesContainer) {
                    messagesContainer.scrollTop = messagesContainer.scrollHeight;
                }
            }, 100);
        ");
    }

    public function clearChat()
    {
        $this->messages = [
            [
                'role' => 'assistant',
                'content' => '¡Hola! Soy tu asistente inteligente. ¿En qué puedo ayudarte hoy?',
                'timestamp' => now()->format('H:i')
            ]
        ];
    }
}; ?>

<div class="chatbot-wrapper">
    <!-- Botón flotante del chatbot -->
    <div class="chatbot-toggle" wire:click="toggleChat">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
            <path d="M16 8c0 3.866-3.582 7-8 7a8.841 8.841 0 0 1-4.083-.98L2 16l1.338-3.123C2.493 12.076 2 10.096 2 8c0-3.866 3.582-7 8-7s8 3.134 8 7M7.5 8a.5.5 0 0 0-1 0h1zm-3-1a.5.5 0 0 0 0 1h6a.5.5 0 0 0 0-1h-6zm8 0a.5.5 0 0 0 0 1h3a.5.5 0 0 0 0-1h-3z"/>
        </svg>
    </div>

    <!-- Ventana del chatbot -->
    @if($isOpen)
    <div class="chatbot-container">
        <div class="chatbot-header">
            <div class="chatbot-header-content">
                <h6 class="mb-0">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" style="margin-right: 8px;">
                        <path d="M16 8c0 3.866-3.582 7-8 7a8.841 8.841 0 0 1-4.083-.98L2 16l1.338-3.123C2.493 12.076 2 10.096 2 8c0-3.866 3.582-7 8-7s8 3.134 8 7M7.5 8a.5.5 0 0 0-1 0h1zm-3-1a.5.5 0 0 0 0 1h6a.5.5 0 0 0 0-1h-6zm8 0a.5.5 0 0 0 0 1h3a.5.5 0 0 0 0-1h-3z"/>
                    </svg>
                    Asistente Inteligente
                </h6>
            </div>
            <div class="chatbot-header-actions">
                <button type="button" class="btn-icon" wire:click="clearChat" title="Limpiar chat">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8z"/>
                    </svg>
                </button>
                <button type="button" class="btn-icon" wire:click="toggleChat" title="Cerrar">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8z"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="chatbot-messages" id="chatbot-messages">
            @foreach($messages as $index => $msg)
                <div class="message message-{{ $msg['role'] }}">
                    <div class="message-content">
                        {{ $msg['content'] }}
                    </div>
                    <div class="message-time">{{ $msg['timestamp'] }}</div>
                </div>
            @endforeach
            @if($isLoading)
                <div class="message message-assistant">
                    <div class="message-content">
                        <div class="typing-indicator">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="chatbot-input-container">
            <form wire:submit.prevent="sendMessage" class="chatbot-form">
                <input 
                    type="text" 
                    wire:model="message" 
                    class="chatbot-input" 
                    placeholder="Escribe tu mensaje..."
                    autocomplete="off"
                    id="chatbot-input-field"
                >
                <button type="submit" class="chatbot-send-btn" :disabled="$isLoading">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                        <path d="M15.854.146a.5.5 0 0 1 .11.54l-5.819 14.547a.75.75 0 0 1-1.329.124l-3.178-4.995L.643 7.184a.75.75 0 0 1 .124-1.33L15.314.037a.5.5 0 0 1 .54.11ZM6.636 10.07l2.761 4.338L14.13 2.576zm1.146-1.135L2.637 6.339l7.494 7.494z"/>
                    </svg>
                </button>
            </form>
        </div>
    </div>
    @endif
</div>

@script
<script>
    document.addEventListener('livewire:init', () => {
        // Auto-focus en el input cuando se abre el chat
        Livewire.on('chat-opened', () => {
            setTimeout(() => {
                const input = document.getElementById('chatbot-input-field');
                if (input) {
                    input.focus();
                }
            }, 100);
        });
    });

    // Permitir enviar mensaje con Enter
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('chatbot-input-field');
        if (input) {
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    const form = input.closest('form');
                    if (form) {
                        form.requestSubmit();
                    }
                }
            });
        }
    });
</script>
@endscript

