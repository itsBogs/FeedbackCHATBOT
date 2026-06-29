# Q'n Tea House AI Chatbot

## Overview
An intelligent AI-powered chatbot assistant that helps users navigate the Q'n Tea House Customer Feedback System. The chatbot provides real-time assistance, answers questions, and guides users through the account creation, login, and feedback submission processes.

## Features

### 🤖 Intelligent Conversation
- Natural language understanding
- Context-aware responses
- Knowledge base covering all system features
- Quick reply suggestions for common questions

### 📚 Comprehensive Knowledge Base
The chatbot can help with:
- **Account Management**: Creating accounts, logging in, password recovery
- **Feedback System**: How to leave feedback, understanding feedback codes, rating system
- **Product Information**: Menu items, product categories
- **Navigation**: Guide users through different pages
- **General Information**: About Q'n Tea House, contact info, services

### 💬 Interactive Features
- Real-time chat interface
- Typing indicators
- Quick reply buttons
- Conversation history
- Smooth animations and transitions

### 📱 Responsive Design
- Mobile-friendly
- Fixed position chat widget
- Collapsible chat window
- Optimized for all screen sizes

## Installation

### 1. Files Included
- `chatbot.js` - Main chatbot JavaScript file

### 2. Integration
The chatbot has been automatically integrated into all pages:
- ✅ index.php (Homepage)
- ✅ login.php (Login page)
- ✅ main.php (Feedback page)
- ✅ admin.php (Admin panel)

### 3. Script Tag
Each page includes:
```html
<script src="chatbot.js" defer></script>
```

## Usage

### For Users
1. **Opening the Chat**: Click the blue chat button in the bottom-right corner
2. **Asking Questions**: Type your question in the input field or click a quick reply button
3. **Getting Help**: The chatbot will provide relevant information and suggestions
4. **Navigation**: Use quick replies to explore different topics

### For Developers
The chatbot is implemented as a JavaScript class:

```javascript
class QnTeaHouseChatbot {
    constructor() {
        this.isOpen = false;
        this.conversationHistory = [];
        this.init();
    }
    // ... methods
}
```

## Knowledge Base Topics

### Account Creation
- How to create an account
- Required information (name, age, gender, telephone)
- Telephone number validation (must be 11 digits starting with 09)
- Duplicate account handling

### Login System
- How to login
- Using telephone as password
- Forgot password/details
- Account recovery options

### Feedback Process
1. **Product Selection**: Choose products to review
2. **Feedback Code**: Enter valid code (qnteahouse, qnteafeedback)
3. **Rating & Comments**: Rate 1-5 stars, add comments
4. **Submission**: Submit feedback and suggestions

### Feedback Codes
- **qnteahouse** - General feedback code
- **qnteafeedback** - Alternative feedback code
- Where to find codes (receipts, store, promotional materials)

### Star Rating System
- ⭐⭐⭐⭐⭐ (5 stars) - Excellent
- ⭐⭐⭐⭐ (4 stars) - Very good
- ⭐⭐⭐ (3 stars) - Good
- ⭐⭐ (2 stars) - Below average
- ⭐ (1 star) - Poor

### Anonymous Feedback
Users can leave feedback without creating an account by clicking "Leave Feedback Without Account"

## Customization

### Adding New Knowledge
To add new topics to the knowledge base, edit the `initializeKnowledgeBase()` method in `chatbot.js`:

```javascript
this.knowledgeBase = {
    'keyword1|keyword2': {
        response: 'Your response here...',
        quickReplies: ['Option 1', 'Option 2']
    },
    // Add more entries
};
```

### Styling
All styles are contained within the chatbot script. To modify colors, sizes, or animations, edit the CSS in the `injectStyles()` method.

### Branding
Current branding:
- **Color**: Blue (#007bff, #0056b3)
- **Icon**: 🧋 (Bubble tea emoji)
- **Name**: Q'n Tea Assistant

## Technical Details

### Technologies
- **Pure JavaScript** (ES6+)
- **No external dependencies**
- **CSS3 animations**
- **DOM manipulation**

### Browser Compatibility
- Chrome/Edge (latest)
- Firefox (latest)
- Safari (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

### Performance
- Lightweight (~25KB uncompressed)
- Fast initialization
- Smooth animations
- Minimal memory footprint

## Features Breakdown

### 1. Context Detection
The chatbot detects which page the user is on and provides context-specific help:
- Homepage: Account creation and login guidance
- Login page: Login assistance
- Feedback page: Step-by-step feedback instructions

### 2. Pattern Matching
Uses keyword matching to understand user intent:
- Multiple keywords per topic
- Case-insensitive matching
- Partial matching support

### 3. Quick Replies
Suggests relevant follow-up questions based on context:
- Reduces typing
- Improves user experience
- Guides conversation flow

### 4. Conversation History
Stores conversation for context:
- User messages
- Bot responses
- Timestamps

### 5. Visual Feedback
- Typing indicators
- Message animations
- Smooth transitions
- Hover effects

## Troubleshooting

### Chatbot Not Appearing
- Ensure `chatbot.js` is in the correct directory
- Check browser console for errors
- Verify script tag is present in HTML
- Clear browser cache

### Styling Issues
- Check for CSS conflicts
- Ensure z-index is high enough (9999)
- Verify viewport meta tag is present

### Functionality Issues
- Check JavaScript console for errors
- Ensure DOM is fully loaded
- Verify browser compatibility

## Future Enhancements

### Potential Features
- 🔄 AI Integration (OpenAI, Google Gemini)
- 💾 Save conversation history to database
- 🌐 Multi-language support
- 📊 Analytics and insights
- 🎨 Theme customization options
- 🔔 Proactive notifications
- 📧 Email transcript option
- 🎯 Intent classification
- 🤖 Machine learning for better responses

### API Integration Ideas
```javascript
// Example: OpenAI Integration
async generateAIResponse(userMessage) {
    const response = await fetch('https://api.openai.com/v1/chat/completions', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': 'Bearer YOUR_API_KEY'
        },
        body: JSON.stringify({
            model: 'gpt-4',
            messages: [{role: 'user', content: userMessage}]
        })
    });
    return await response.json();
}
```

## Support

For questions or issues:
1. Check this README
2. Review the knowledge base in `chatbot.js`
3. Contact the development team

## Version History

### v1.0 (Current)
- Initial release
- Complete knowledge base
- All core features implemented
- Integrated into all pages

## License

This chatbot is part of the Q'n Tea House Customer Feedback System.
© 2025 Q'n Tea House. All rights reserved.

## Credits

**Developed for**: Q'n Tea House  
**Purpose**: Customer assistance and feedback system navigation  
**Technology**: Vanilla JavaScript, CSS3  
**Design**: Modern, responsive UI with smooth animations

---

## Quick Start Guide

### For Users
1. Click the blue chat button (bottom-right)
2. Ask any question about:
   - Creating an account
   - Logging in
   - Leaving feedback
   - System navigation
3. Follow quick reply suggestions
4. Get instant help!

### For Administrators
- The chatbot works on all pages including admin
- No configuration needed
- Automatic initialization
- Zero maintenance required

### Example Conversations

**Creating an Account:**
```
User: How do I create an account?
Bot: To create an account at Q'n Tea House:
     1. Click the "Create Account" button...
     [Quick replies: How do I login?, How do I leave feedback?]
```

**Login Help:**
```
User: I can't login
Bot: If you can't login or forgot your details:
     Your telephone number IS your password!
     [Quick replies: Create new account, How do I login?]
```

**Feedback Process:**
```
User: How do I leave feedback?
Bot: Here's how to leave feedback:
     Step 1: Select Products...
     [Quick replies: What are feedback codes?, What products can I review?]
```

---

**Enjoy your enhanced Q'n Tea House experience! 🧋**
