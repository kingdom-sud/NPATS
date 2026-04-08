<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/flash.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/virtual-receptionist-ai.php';

require_login();

// Initialize virtual receptionist
$district = $_GET['district'] ?? 'Maseru';
$virtual_assistant = new VirtualReceptionistAI();

render_header('Virtual Receptionist - ' . e($district));
?>

<div class="row justify-content-center fade-in">
  <div class="col-12 col-lg-10">
    <div class="glass p-4">
      <div class="page-title">
        <div>
          <h3 class="mb-1">Virtual Receptionist</h3>
          <div class="text-muted small">AI-powered assistance for <?= e($district) ?> District</div>
        </div>
        <div class="district-selector">
          <select class="form-select" onchange="changeDistrict(this.value)">
            <?php foreach (['Maseru', 'Berea', 'Leribe', 'Butha-Buthe', 'Mafeteng', 'Mohale\'s Hoek', 'Quthing', 'Qacha\'s Nek', 'Mokhotlong', 'Thaba-Tseka'] as $d): ?>
              <option value="<?= e($d) ?>" <?= ($district === $d ? 'selected' : '') ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Virtual Avatar -->
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="avatar-container">
            <div class="avatar-wrapper">
              <div class="avatar-base">
                <div class="avatar-face">
                  <div class="avatar-eyes" id="avatarEyes">
                    <div class="eye left-eye"></div>
                    <div class="eye right-eye"></div>
                  </div>
                  <div class="avatar-mouth" id="avatarMouth"></div>
                </div>
                <div class="avatar-body"></div>
              </div>
              <div class="avatar-glow" id="avatarGlow"></div>
            </div>
            <div class="avatar-info">
              <div class="avatar-name" id="avatarName">NPATS Assistant</div>
              <div class="avatar-status" id="avatarStatus">Ready to help</div>
              <div class="avatar-district"><?= e($district) ?> District</div>
            </div>
          </div>
        </div>
        
        <div class="col-md-8">
          <div class="chat-container">
            <div class="chat-header">
              <div class="chat-title">Virtual Assistant</div>
              <div class="chat-controls">
                <button class="btn btn-sm btn-outline-primary" onclick="toggleVoice()" id="voiceBtn">
                  <span class="btn-icon">🎤</span>
                  <span class="btn-text">Voice</span>
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="toggleLanguage()">
                  <span class="btn-icon">🌐</span>
                  <span class="btn-text">Language</span>
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="clearChat()">
                  <span class="btn-icon">🗑️</span>
                  <span class="btn-text">Clear</span>
                </button>
              </div>
            </div>
            
            <div class="chat-messages" id="chatMessages">
              <div class="message assistant-message">
                <div class="message-avatar">🤖</div>
                <div class="message-content">
                  <div class="message-text">Hello! I'm your virtual passport assistant for <?= e($district) ?> District. How can I help you today?</div>
                  <div class="message-time">Just now</div>
                </div>
              </div>
            </div>
            
            <div class="chat-input-container">
              <div class="quick-actions">
                <button class="quick-action-btn" onclick="sendQuickMessage('apply')">
                  <span class="action-icon">📝</span>
                  <span class="action-text">Apply for Passport</span>
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('status')">
                  <span class="action-icon">🔍</span>
                  <span class="action-text">Check Status</span>
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('documents')">
                  <span class="action-icon">📄</span>
                  <span class="action-text">Documents</span>
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('office')">
                  <span class="action-icon">📍</span>
                  <span class="action-text">Office Info</span>
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('payment')">
                  <span class="action-icon">💳</span>
                  <span class="action-text">Payment</span>
                </button>
                <button class="quick-action-btn" onclick="sendQuickMessage('help')">
                  <span class="action-icon">❓</span>
                  <span class="action-text">Help</span>
                </button>
              </div>
              
              <div class="input-group">
                <input type="text" class="form-control" id="messageInput" 
                       placeholder="Type your message here..." 
                       onkeypress="handleKeyPress(event)">
                <button class="btn btn-primary" onclick="sendMessage()">
                  <span class="btn-icon">💬</span>
                </button>
              </div>
              
              <div class="voice-input" id="voiceInput" style="display: none;">
                <button class="btn btn-danger" onclick="stopVoiceRecording()">
                  <span class="btn-icon">🛑</span>
                  Stop Recording
                </button>
                <div class="voice-indicator">
                  <div class="voice-wave"></div>
                  <div class="voice-wave"></div>
                  <div class="voice-wave"></div>
                  <div class="voice-wave"></div>
                  <div class="voice-wave"></div>
                </div>
                <div class="voice-text">Listening...</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

      <!-- Assistant Features -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="features-container">
            <h5 class="mb-3">Assistant Features</h5>
            <div class="features-grid">
              <div class="feature-card">
                <div class="feature-icon">🤖</div>
                <div class="feature-content">
                  <div class="feature-title">AI-Powered</div>
                  <div class="feature-description">Intelligent responses to your queries</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">🌐</div>
                <div class="feature-content">
                  <div class="feature-title">Multi-Language</div>
                  <div class="feature-description">English and Sesotho support</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">🎤</div>
                <div class="feature-content">
                  <div class="feature-title">Voice Commands</div>
                  <div class="feature-description">Speak your requests naturally</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">📱</div>
                <div class="feature-content">
                  <div class="feature-title">Mobile Friendly</div>
                  <div class="feature-description">Works on all devices</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <div class="feature-content">
                  <div class="feature-title">Instant Response</div>
                  <div class="feature-description">Real-time assistance</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <div class="feature-content">
                  <div class="feature-title">Secure</div>
                  <div class="feature-description">Your data is protected</div>
                </div>
              </div>
              
              <div class="feature-card">
                <div class="feature-icon">📊</div>
                <div class="feature-content">
                  <div class="feature-title">Analytics</div>
                  <div class="feature-description">Tracks common questions</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Service Categories -->
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <div class="service-categories">
            <h5 class="mb-3">Service Categories</h5>
            <div class="category-list">
              <div class="category-item" onclick="selectCategory('application')">
                <div class="category-icon">📝</div>
                <div class="category-content">
                  <div class="category-title">Application Help</div>
                  <div class="category-description">Guidance with passport applications</div>
                </div>
              </div>
              
              <div class="category-item" onclick="selectCategory('documents')">
                <div class="category-icon">📄</div>
                <div class="category-content">
                  <div class="category-title">Document Requirements</div>
                  <div class="category-description">Required documents and formats</div>
                </div>
              </div>
              
              <div class="category-item" onclick="selectCategory('payment')">
                <div class="category-icon">💳</div>
                <div class="category-content">
                  <div class="category-title">Payment Information</div>
                  <div class="category-description">Fees, methods, and subsidies</div>
                </div>
              </div>
              
              <div class="category-item" onclick="selectCategory('office')">
                <div class="category-icon">📍</div>
                <div class="category-content">
                  <div class="category-title">Office Information</div>
                  <div class="category-description">Hours, location, and directions</div>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="col-md-6">
          <div class="assistance-options">
            <h5 class="mb-3">Special Assistance</h5>
            <div class="assistance-list">
              <div class="assistance-item" onclick="requestAssistance('disability')">
                <div class="assistance-icon">♿</div>
                <div class="assistance-content">
                  <div class="assistance-title">Disability Support</div>
                  <div class="assistance-description">Wheelchair access and priority service</div>
                </div>
              </div>
              
              <div class="assistance-item" onclick="requestAssistance('elderly')">
                <div class="assistance-icon">👴</div>
                <div class="assistance-content">
                  <div class="assistance-title">Elderly Support</div>
                  <div class="assistance-description">Priority service and simplified procedures</div>
                </div>
              </div>
              
              <div class="assistance-item" onclick="requestAssistance('language')">
                <div class="assistance-icon">🌐</div>
                <div class="assistance-content">
                  <div class="assistance-title">Language Support</div>
                  <div class="assistance-description">Interpreter services available</div>
                </div>
              </div>
              
              <div class="assistance-item" onclick="requestAssistance('technical')">
                <div class="assistance-icon">🔧</div>
                <div class="assistance-content">
                  <div class="assistance-title">Technical Support</div>
                  <div class="assistance-description">Help with online services</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Office Information -->
      <div class="row g-3 mb-4">
        <div class="col-12">
          <div class="office-info-panel">
            <h5 class="mb-3">Office Information</h5>
            <div class="office-details">
              <div class="office-card">
                <div class="office-header">
                  <div class="office-name"><?= e($district) ?> District Office</div>
                  <div class="office-status open">Open Now</div>
                </div>
                <div class="office-content">
                  <div class="office-info-row">
                    <div class="office-icon">📍</div>
                    <div class="office-text">
                      <div class="office-label">Address</div>
                      <div class="office-value"><?= getOfficeAddress($district) ?></div>
                    </div>
                  </div>
                  <div class="office-info-row">
                    <div class="office-icon">📞</div>
                    <div class="office-text">
                      <div class="office-label">Phone</div>
                      <div class="office-value"><?= getOfficePhone($district) ?></div>
                    </div>
                  </div>
                  <div class="office-info-row">
                    <div class="office-icon">🕐</div>
                    <div class="office-text">
                      <div class="office-label">Hours</div>
                      <div class="office-value"><?= getOfficeHours($district) ?></div>
                    </div>
                  </div>
                  <div class="office-info-row">
                    <div class="office-icon">⏱️</div>
                    <div class="office-text">
                      <div class="office-label">Current Wait</div>
                      <div class="office-value"><?= getWaitTime($district) ?> minutes</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Web Speech API for voice support -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Virtual Receptionist Variables
let currentDistrict = '<?= e($district) ?>';
let isListening = false;
let recognition;
let synthesis;
let currentLanguage = 'en';

// Initialize speech recognition
function initializeSpeechRecognition() {
    if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        recognition = new SpeechRecognition();
        
        recognition.continuous = false;
        recognition.interimResults = false;
        recognition.lang = currentLanguage === 'st' ? 'st-ZA' : 'en-US';
        
        recognition.onresult = function(event) {
            const transcript = event.results[0][0].transcript;
            document.getElementById('messageInput').value = transcript;
            sendMessage();
        };
        
        recognition.onerror = function(event) {
            console.error('Speech recognition error:', event.error);
            updateAvatarState('error');
        };
        
        recognition.onend = function() {
            stopVoiceRecording();
        };
    }
}

// Initialize speech synthesis
function initializeSpeechSynthesis() {
    if ('speechSynthesis' in window) {
        synthesis = window.speechSynthesis;
    }
}

// Change district
function changeDistrict(district) {
    currentDistrict = district;
    window.location.href = '?district=' + encodeURIComponent(district);
}

// Toggle voice input
function toggleVoice() {
    if (isListening) {
        stopVoiceRecording();
    } else {
        startVoiceRecording();
    }
}

// Start voice recording
function startVoiceRecording() {
    if (!recognition) {
        showMessage('Voice recognition not supported in your browser');
        return;
    }
    
    isListening = true;
    document.getElementById('voiceInput').style.display = 'flex';
    document.getElementById('messageInput').style.display = 'none';
    document.getElementById('voiceBtn').innerHTML = '<span class="btn-icon">🛑</span><span class="btn-text">Stop</span>';
    
    updateAvatarState('listening');
    recognition.start();
}

// Stop voice recording
function stopVoiceRecording() {
    if (recognition && isListening) {
        recognition.stop();
    }
    
    isListening = false;
    document.getElementById('voiceInput').style.display = 'none';
    document.getElementById('messageInput').style.display = 'block';
    document.getElementById('voiceBtn').innerHTML = '<span class="btn-icon">🎤</span><span class="btn-text">Voice</span>';
    
    updateAvatarState('idle');
}

// Toggle language
function toggleLanguage() {
    currentLanguage = currentLanguage === 'en' ? 'st' : 'en';
    const langText = currentLanguage === 'en' ? 'English' : 'Sesotho';
    
    showMessage(`Language changed to ${langText}`);
    
    // Update speech recognition language
    if (recognition) {
        recognition.lang = currentLanguage === 'st' ? 'st-ZA' : 'en-US';
    }
}

// Send message
function sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    
    if (!message) return;
    
    // Add user message to chat
    addMessageToChat(message, 'user');
    
    // Clear input
    input.value = '';
    
    // Show typing indicator
    updateAvatarState('thinking');
    
    // Simulate AI response
    setTimeout(() => {
        const response = generateAIResponse(message);
        addMessageToChat(response, 'assistant');
        speakResponse(response);
        updateAvatarState('idle');
    }, 1500);
}

// Send quick message
function sendQuickMessage(type) {
    const messages = {
        'apply': 'I want to apply for a passport',
        'status': 'Check my application status',
        'documents': 'What documents do I need?',
        'office': 'Where is the office located?',
        'payment': 'How much does a passport cost?',
        'help': 'I need help with something'
    };
    
    document.getElementById('messageInput').value = messages[type];
    sendMessage();
}

// Add message to chat
function addMessageToChat(message, sender) {
    const chatMessages = document.getElementById('chatMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = `message ${sender}-message`;
    
    const avatar = sender === 'user' ? '👤' : '🤖';
    const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    
    messageDiv.innerHTML = `
        <div class="message-avatar">${avatar}</div>
        <div class="message-content">
            <div class="message-text">${message}</div>
            <div class="message-time">${time}</div>
        </div>
    `;
    
    chatMessages.appendChild(messageDiv);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

// Generate AI response
function generateAIResponse(message) {
    const responses = {
        'apply': 'I can help you apply for a passport! First, I\'ll need to know what type of passport you need (first-time, renewal, lost, or damaged). Then I can guide you through the specific requirements and process.',
        'status': 'I can check your application status! Please provide your application number or reference ID, and I\'ll look up the current status and estimated completion time.',
        'documents': 'For passport applications, you\'ll need: valid national ID, birth certificate, 2 recent passport photos (35mm x 45mm), and proof of residence. The photos must have a white background and show your full face clearly.',
        'office': `The ${currentDistrict} District office is located at ${getOfficeAddress(currentDistrict)}. Current hours: ${getOfficeHours(currentDistrict)}. Current wait time: ${getWaitTime(currentDistrict)} minutes.`,
        'payment': 'Passport fees vary by type: Standard - GHS 100, Urgent - GHS 150, Express - GHS 130. You can pay via mobile money, credit/debit card, cash, or government subsidy if eligible.',
        'help': 'I\'m here to help! You can ask me about: passport applications, document requirements, office information, payment methods, application status, or special assistance. What would you like to know?'
    };
    
    // Check for keywords
    const lowerMessage = message.toLowerCase();
    for (const [key, response] of Object.entries(responses)) {
        if (lowerMessage.includes(key)) {
            return response;
        }
    }
    
    return responses['help'];
}

// Speak response
function speakResponse(text) {
    if (!synthesis) return;
    
    // Cancel any ongoing speech
    synthesis.cancel();
    
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = currentLanguage === 'st' ? 'st-ZA' : 'en-US';
    utterance.rate = 0.9;
    utterance.pitch = 1;
    utterance.volume = 0.8;
    
    synthesis.speak(utterance);
}

// Update avatar state
function updateAvatarState(state) {
    const avatarEyes = document.getElementById('avatarEyes');
    const avatarMouth = document.getElementById('avatarMouth');
    const avatarGlow = document.getElementById('avatarGlow');
    const avatarStatus = document.getElementById('avatarStatus');
    
    // Remove all state classes
    avatarEyes.className = 'avatar-eyes';
    avatarMouth.className = 'avatar-mouth';
    avatarGlow.className = 'avatar-glow';
    
    switch (state) {
        case 'idle':
            avatarEyes.classList.add('idle');
            avatarMouth.classList.add('idle');
            avatarStatus.textContent = 'Ready to help';
            break;
        case 'listening':
            avatarEyes.classList.add('listening');
            avatarMouth.classList.add('listening');
            avatarGlow.classList.add('listening');
            avatarStatus.textContent = 'Listening...';
            break;
        case 'thinking':
            avatarEyes.classList.add('thinking');
            avatarMouth.classList.add('thinking');
            avatarStatus.textContent = 'Thinking...';
            break;
        case 'speaking':
            avatarEyes.classList.add('speaking');
            avatarMouth.classList.add('speaking');
            avatarStatus.textContent = 'Speaking...';
            break;
        case 'error':
            avatarEyes.classList.add('error');
            avatarMouth.classList.add('error');
            avatarGlow.classList.add('error');
            avatarStatus.textContent = 'Error occurred';
            break;
    }
}

// Select category
function selectCategory(category) {
    const messages = {
        'application': 'Tell me about passport applications',
        'documents': 'What documents do I need?',
        'payment': 'How much does a passport cost?',
        'office': 'Where is the office located?'
    };
    
    document.getElementById('messageInput').value = messages[category];
    sendMessage();
}

// Request assistance
function requestAssistance(type) {
    const messages = {
        'disability': 'I need disability assistance',
        'elderly': 'I need elderly assistance',
        'language': 'I need language assistance',
        'technical': 'I need technical support'
    };
    
    document.getElementById('messageInput').value = messages[type];
    sendMessage();
}

// Clear chat
function clearChat() {
    const chatMessages = document.getElementById('chatMessages');
    chatMessages.innerHTML = `
        <div class="message assistant-message">
            <div class="message-avatar">🤖</div>
            <div class="message-content">
                <div class="message-text">Chat cleared. How can I help you?</div>
                <div class="message-time">Just now</div>
            </div>
        </div>
    `;
}

// Show message
function showMessage(message) {
    const messageDiv = document.createElement('div');
    messageDiv.className = 'alert alert-info';
    messageDiv.textContent = message;
    document.querySelector('.glass').prepend(messageDiv);
    
    setTimeout(() => {
        messageDiv.remove();
    }, 3000);
}

// Handle key press
function handleKeyPress(event) {
    if (event.key === 'Enter') {
        sendMessage();
    }
}

// Helper functions
function getOfficeAddress(district) {
    const addresses = {
        'Maseru': 'Main Street, Maseru',
        'Berea': 'Market Street, Berea',
        'Leribe': 'Government Road, Leribe',
        'Butha-Buthe': 'Main Road, Butha-Buthe',
        'Mafeteng': 'Church Street, Mafeteng',
        'Mohale\'s Hoek': 'District Road, Mohale\'s Hoek',
        'Quthing': 'Main Street, Quthing',
        'Qacha\'s Nek': 'Border Road, Qacha\'s Nek',
        'Mokhotlong': 'Main Street, Mokhotlong',
        'Thaba-Tseka': 'District Road, Thaba-Tseka'
    };
    return addresses[district] || 'District Office Address';
}

function getOfficePhone(district) {
    const phones = {
        'Maseru': '+266 2231 1234',
        'Berea': '+266 2631 1234',
        'Leribe': '+266 2731 1234',
        'Butha-Buthe': '+266 3331 1234',
        'Mafeteng': '+266 5831 1234',
        'Mohale\'s Hoek': '+266 5931 1234',
        'Quthing': '+266 6631 1234',
        'Qacha\'s Nek': '+266 5131 1234',
        'Mokhotlong': '+266 7631 1234',
        'Thaba-Tseka': '+266 5031 1234'
    };
    return phones[district] || '+266 1234 5678';
}

function getOfficeHours(district) {
    const hours = {
        'Maseru': '08:00 - 16:30',
        'Berea': '08:00 - 16:00',
        'Leribe': '08:00 - 16:00',
        'Butha-Buthe': '08:00 - 15:30',
        'Mafeteng': '08:00 - 16:00',
        'Mohale\'s Hoek': '08:00 - 15:30',
        'Quthing': '08:00 - 15:00',
        'Qacha\'s Nek': '08:00 - 15:00',
        'Mokhotlong': '08:00 - 14:30',
        'Thaba-Tseka': '08:00 - 15:00'
    };
    return hours[district] || '08:00 - 16:00';
}

function getWaitTime(district) {
    const waitTimes = {
        'Maseru': 45,
        'Berea': 30,
        'Leribe': 35,
        'Butha-Buthe': 25,
        'Mafeteng': 30,
        'Mohale\'s Hoek': 20,
        'Quthing': 15,
        'Qacha\'s Nek': 10,
        'Mokhotlong': 5,
        'Thaba-Tseka': 8
    };
    return waitTimes[district] || 30;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    initializeSpeechRecognition();
    initializeSpeechSynthesis();
    updateAvatarState('idle');
    
    // Add welcome message based on time
    const hour = new Date().getHours();
    let greeting = 'Hello';
    if (hour < 12) greeting = 'Good morning';
    else if (hour < 18) greeting = 'Good afternoon';
    else greeting = 'Good evening';
    
    setTimeout(() => {
        updateAvatarState('speaking');
        speakResponse(`${greeting}! I'm your virtual passport assistant for ${currentDistrict} District. How can I help you today?`);
        setTimeout(() => updateAvatarState('idle'), 3000);
    }, 1000);
});
</script>

<style>
/* Virtual Receptionist Styles */
.avatar-container {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
}

.avatar-wrapper {
    position: relative;
    display: inline-block;
}

.avatar-base {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-radius: 50%;
    position: relative;
    margin: 0 auto 15px;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
}

.avatar-face {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 60px;
    height: 60px;
}

.avatar-eyes {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.eye {
    width: 12px;
    height: 12px;
    background: white;
    border-radius: 50%;
    transition: all 0.3s ease;
}

.avatar-eyes.listening .eye {
    animation: blink 1s infinite;
}

.avatar-eyes.thinking .eye {
    animation: lookAround 2s infinite;
}

.avatar-eyes.speaking .eye {
    animation: blink 0.5s infinite;
}

.avatar-eyes.error .eye {
    background: #dc3545;
}

.avatar-mouth {
    width: 20px;
    height: 8px;
    background: white;
    border-radius: 0 0 10px 10px;
    margin: 0 auto;
    transition: all 0.3s ease;
}

.avatar-mouth.listening {
    animation: talking 0.5s infinite;
}

.avatar-mouth.thinking {
    animation: thinking 1s infinite;
}

.avatar-mouth.speaking {
    animation: talking 0.3s infinite;
}

.avatar-mouth.error {
    background: #dc3545;
}

.avatar-glow {
    position: absolute;
    top: -10px;
    left: -10px;
    right: -10px;
    bottom: -10px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(0, 123, 255, 0.3), transparent);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.avatar-glow.listening {
    opacity: 1;
    animation: pulse 2s infinite;
}

.avatar-glow.error {
    background: radial-gradient(circle, rgba(220, 53, 69, 0.3), transparent);
    opacity: 1;
}

.avatar-info {
    text-align: center;
}

.avatar-name {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.avatar-status {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.avatar-district {
    font-size: 0.8rem;
    color: #6c757d;
    font-weight: bold;
}

.chat-container {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    height: 500px;
    display: flex;
    flex-direction: column;
}

.chat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid rgba(0, 123, 255, 0.2);
}

.chat-title {
    font-size: 1.1rem;
    font-weight: bold;
    color: #007bff;
}

.chat-controls {
    display: flex;
    gap: 10px;
}

.chat-messages {
    flex: 1;
    overflow-y: auto;
    margin-bottom: 15px;
    padding: 15px;
    background: rgba(0, 0, 0, 0.05);
    border-radius: 8px;
}

.message {
    display: flex;
    margin-bottom: 15px;
    align-items: flex-start;
}

.assistant-message {
    justify-content: flex-start;
}

.user-message {
    justify-content: flex-end;
}

.message-avatar {
    font-size: 2rem;
    margin: 0 10px;
    flex-shrink: 0;
}

.message-content {
    max-width: 70%;
    background: rgba(255, 255, 255, 0.1);
    padding: 12px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.user-message .message-content {
    background: rgba(0, 123, 255, 0.1);
    border-color: rgba(0, 123, 255, 0.3);
}

.message-text {
    font-size: 0.9rem;
    color: #212529;
    margin-bottom: 5px;
    line-height: 1.4;
}

.message-time {
    font-size: 0.8rem;
    color: #6c757d;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 8px;
    margin-bottom: 15px;
}

.quick-action-btn {
    background: rgba(0, 123, 255, 0.1);
    border: 1px solid rgba(0, 123, 255, 0.2);
    padding: 10px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
}

.quick-action-btn:hover {
    background: rgba(0, 123, 255, 0.2);
    transform: translateY(-2px);
}

.action-icon {
    font-size: 1.5rem;
}

.action-text {
    font-size: 0.8rem;
    color: #007bff;
    font-weight: bold;
}

.input-group {
    display: flex;
    gap: 10px;
}

.voice-input {
    display: flex;
    align-items: center;
    gap: 15px;
    background: rgba(220, 53, 69, 0.1);
    padding: 15px;
    border-radius: 8px;
    border: 1px solid rgba(220, 53, 69, 0.3);
}

.voice-indicator {
    display: flex;
    gap: 3px;
}

.voice-wave {
    width: 4px;
    height: 20px;
    background: #dc3545;
    border-radius: 2px;
    animation: wave 1s infinite;
}

.voice-text {
    color: #dc3545;
    font-weight: bold;
}

.features-container {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.feature-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    text-align: center;
    transition: transform 0.3s ease;
}

.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
}

.feature-icon {
    font-size: 2rem;
    margin-bottom: 10px;
}

.feature-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.feature-description {
    font-size: 0.9rem;
    color: #6c757d;
}

.service-categories {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.category-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.category-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 15px;
}

.category-item:hover {
    background: rgba(0, 123, 255, 0.2);
    transform: translateY(-2px);
}

.category-icon {
    font-size: 2rem;
    flex-shrink: 0;
}

.category-content {
    flex: 1;
}

.category-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.category-description {
    font-size: 0.9rem;
    color: #6c757d;
}

.assistance-options {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.assistance-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.assistance-item {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 15px;
}

.assistance-item:hover {
    background: rgba(0, 123, 255, 0.2);
    transform: translateY(-2px);
}

.assistance-icon {
    font-size: 2rem;
    flex-shrink: 0;
}

.assistance-content {
    flex: 1;
}

.assistance-title {
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.assistance-description {
    font-size: 0.9rem;
    color: #6c757d;
}

.office-info-panel {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 12px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.office-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid rgba(0, 123, 255, 0.2);
}

.office-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.office-name {
    font-size: 1.2rem;
    font-weight: bold;
    color: #007bff;
}

.office-status {
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.8rem;
    font-weight: bold;
}

.office-status.open {
    background: #28a745;
    color: white;
}

.office-content {
    display: grid;
    gap: 10px;
}

.office-info-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

.office-icon {
    font-size: 1.5rem;
    flex-shrink: 0;
}

.office-text {
    flex: 1;
}

.office-label {
    font-weight: bold;
    color: #495057;
    margin-bottom: 3px;
}

.office-value {
    color: #212529;
}

.district-selector {
    display: flex;
    align-items: center;
}

.district-selector select {
    margin-left: 10px;
    min-width: 150px;
}

/* Animations */
@keyframes blink {
    0%, 100% { transform: scaleY(1); }
    50% { transform: scaleY(0.1); }
}

@keyframes lookAround {
    0% { transform: translateX(0); }
    25% { transform: translateX(-3px); }
    75% { transform: translateX(3px); }
    100% { transform: translateX(0); }
}

@keyframes talking {
    0%, 100% { border-radius: 0 0 10px 10px; }
    50% { border-radius: 10px 10px 0 0; }
}

@keyframes thinking {
    0%, 100% { transform: translateX(0); }
    50% { transform: translateX(3px); }
}

@keyframes pulse {
    0%, 100% { opacity: 0.3; }
    50% { opacity: 1; }
}

@keyframes wave {
    0%, 100% { height: 10px; }
    50% { height: 5px; }
}

/* Responsive */
@media (max-width: 768px) {
    .avatar-base {
        width: 100px;
        height: 100px;
    }
    
    .chat-container {
        height: 400px;
    }
    
    .quick-actions {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .features-grid {
        grid-template-columns: 1fr;
    }
    
    .category-list {
        grid-template-columns: 1fr;
    }
    
    .assistance-list {
        grid-template-columns: 1fr;
    }
    
    .office-content {
        grid-template-columns: 1fr;
    }
    
    .chat-controls {
        flex-wrap: wrap;
        gap: 5px;
    }
}
</style>

<?php render_footer(); ?>
