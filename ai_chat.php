<?php
session_start();

if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

require_once 'config.php';

$user_id = (int)$_SESSION['user_id'];
$name = $_SESSION['name'] ?? 'User';

// ==============================
// SECURE API KEY (FROM .env)
// ==============================
$env = parse_ini_file(__DIR__ . '/.env');
$groq_api_key = $env['GROQ_API_KEY'] ?? '';

// Handle user message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $user_message = trim($_POST['message']);
    
    if (!empty($user_message)) {
        $chat_history = $_SESSION['chat_history'] ?? [];
        $chat_history[] = ['type' => 'user', 'message' => htmlspecialchars($user_message)];

        // Prepare messages for Groq
        $messages = [];
        foreach ($chat_history as $msg) {
            $messages[] = [
                'role' => $msg['type'] === 'user' ? 'user' : 'assistant',
                'content' => $msg['message']
            ];
        }

        // System prompt
        array_unshift($messages, [
            'role' => 'system',
            'content' => 'You are a helpful, friendly, and professional personal finance assistant. Help with budgeting, saving, investing, debt, and general financial advice. Keep responses clear and actionable.'
        ]);

        $data = [
            'model' => 'llama-3.1-8b-instant',   // ← Updated to supported model
            'messages' => $messages,
            'temperature' => 0.7,
            'max_tokens' => 600
        ];

        $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $groq_api_key
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200) {
            $result = json_decode($response, true);
            $ai_reply = $result['choices'][0]['message']['content'] ?? "Sorry, I couldn't generate a response.";
        } else {
            $ai_reply = "API Error (Code $http_code). Please check your API key or try again later.";
        }

        $chat_history[] = ['type' => 'ai', 'message' => htmlspecialchars($ai_reply)];
        $_SESSION['chat_history'] = $chat_history;
    }
}

// Clear chat
if (isset($_GET['clear'])) {
    unset($_SESSION['chat_history']);
    header("Location: ai_chat.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live AI Finance Assistant</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .chat-box {
            max-width: 850px;
            margin: 20px auto;
            background: rgba(255,255,255,0.06);
            border-radius: 16px;
            padding: 25px;
            height: 75vh;
            display: flex;
            flex-direction: column;
        }
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            margin-bottom: 20px;
        }
        .message {
            margin: 15px 0;
            padding: 14px 18px;
            border-radius: 12px;
            max-width: 85%;
        }
        .user-message {
            background: #4f8cff;
            color: white;
            margin-left: auto;
        }
        .ai-message {
            background: rgba(255,255,255,0.1);
            margin-right: auto;
        }
        .chat-input-form {
    display: flex;
    width: 100%;
    gap: 8px;
    align-items: center;
}

.chat-input-form input {
    flex: 1;              /* input takes full space */
    padding: 14px;
    font-size: 14px;
}

.chat-input-form button {
    flex: 0 0 auto;      /* ❗ prevents stretching */
    padding: 8px 14px;   /* smaller size */
    font-size: 13px;
    width: auto;         /* ensures it stays small */
    cursor: pointer;
}
    </style>
</head>
<body>
    <div class="container">
        <div class="form-box active">
            <h2>🤖 Live AI Finance Assistant</h2>
            <p>Powered by Groq • Ask anything about your finances</p>

            <div class="chat-box">
                <div class="chat-messages" id="chatArea">
                    <?php if (empty($_SESSION['chat_history'])): ?>
                        <div style="text-align:center; color:#aaa; margin-top:80px;">
                            👋 Hello <?php echo htmlspecialchars($name); ?>!<br><br>
                            Ask me anything about budgeting, saving, investing, or debts.
                        </div>
                    <?php else: ?>
                        <?php foreach ($_SESSION['chat_history'] as $chat): ?>
                            <div class="message <?php echo $chat['type'] === 'user' ? 'user-message' : 'ai-message'; ?>">
                                <?php echo $chat['message']; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <form method="POST" class="chat-input-form">
                    <input type="text" name="message" placeholder="Ask about your budget, savings goal, or investments..." autocomplete="off" required>
                    <button type="submit">Send</button>
                </form>
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <a href="ai_chat.php?clear=1" style="color:#ff5c7a;">Clear Conversation</a> | 
                <a href="user_page.php">← Back to Dashboard</a>
            </div>
        </div>
    </div>

    <script>
        const chatArea = document.getElementById('chatArea');
        if (chatArea) chatArea.scrollTop = chatArea.scrollHeight;
    </script>
</body>
</html>