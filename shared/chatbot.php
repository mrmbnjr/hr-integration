<!--===FLOATING TOOLS===-->
<div class="floating-tools">
    <!-- APPEARANCE BUTTON -->
    <button class="floating-button"
            id="themeToggle"
            title="Change Appearance">
        <i class="fa-solid fa-moon"></i>
    </button>
    <!-- CHATBOT BUTTON -->
    <button class="floating-button chatbot-floating"
            id="chatbotToggle"
            title="RAM-YUM Assistant">
        <i class="fa-solid fa-robot"></i>
    </button>
</div>
<!--===CHATBOT PANEL===-->
<div class="chatbot-panel"
     id="chatbotPanel">
    <!-- HEADER -->
    <div class="chatbot-header">
        <div class="chatbot-title">
            <div class="chatbot-icon">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div>
                <strong>
                    RAM-YUM Assistant
                </strong>
                <span>
                    Workforce Support
                </span>
            </div>
        </div>
        <button id="chatbotClose">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <!-- MESSAGES -->
    <div class="chatbot-messages"
         id="chatbotMessages">
        <div class="bot-message">
            <span>
                Hello! How can I help you today?
            </span>
        </div>
    </div>
    <!-- QUICK QUESTIONS -->
    <div class="chatbot-suggestions">
        <button>
            Attendance
        </button>
        <button>
            Schedule
        </button>
        <button>
            Leave
        </button>
        <button>
            Reports
        </button>
    </div>
    <!-- INPUT -->
    <div class="chatbot-input">
        <input type="text"
               id="chatbotInput"
               placeholder="Ask RAM-YUM Assistant...">
        <button id="chatbotSend">
            <i class="fa-solid fa-paper-plane"></i>
        </button>
    </div>
</div>