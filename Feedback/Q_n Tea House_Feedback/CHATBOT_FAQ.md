# Q'n Tea House Chatbot - Frequently Asked Questions (FAQ)

## 🤔 General Questions

### Q: What is the Q'n Tea House Chatbot?
**A:** It's an intelligent AI assistant that helps users navigate the Q'n Tea House Customer Feedback System. It provides instant answers to questions about account creation, login, feedback submission, and general system navigation.

### Q: Do I need to install anything?
**A:** No! The chatbot is automatically integrated into all pages of the feedback system. Just look for the blue chat button in the bottom-right corner.

### Q: Is the chatbot free to use?
**A:** Yes, absolutely! It's a built-in feature of the Q'n Tea House Feedback System at no additional cost.

### Q: Does it work on mobile?
**A:** Yes! The chatbot is fully responsive and works on all devices - desktop, tablet, and mobile phones.

---

## 🔧 Technical Questions

### Q: What technology does the chatbot use?
**A:** The chatbot is built with pure JavaScript (ES6+) and CSS3. It doesn't require any external libraries or frameworks, making it lightweight and fast.

### Q: Does it use real AI?
**A:** Currently, it uses a sophisticated keyword-matching system with a comprehensive knowledge base. It can be upgraded to use real AI APIs like OpenAI GPT or Google Gemini in the future.

### Q: Is my conversation data saved?
**A:** No. Conversations are stored only in your browser's memory during your session and are cleared when you close the chat or leave the page. No data is sent to any server.

### Q: Why isn't the chatbot showing up?
**A:** Common reasons:
- JavaScript is disabled in your browser
- The `chatbot.js` file is not in the correct directory
- Browser cache needs to be cleared
- Check browser console (F12) for errors

### Q: Can I customize the chatbot appearance?
**A:** Yes! You can modify colors, text, and styling by editing the `chatbot.js` file. See the customization section in `CHATBOT_README.md`.

---

## 💬 Usage Questions

### Q: How do I open the chatbot?
**A:** Click the pulsing blue button with a chat icon in the bottom-right corner of any page.

### Q: How do I close the chatbot?
**A:** Click the "×" button in the top-right corner of the chat window, or click the chat button again.

### Q: What can I ask the chatbot?
**A:** You can ask about:
- Creating an account
- Logging in
- Leaving feedback
- Feedback codes
- Product information
- System navigation
- General Q'n Tea House information

### Q: Does the chatbot understand natural language?
**A:** Yes! You can ask questions in your own words. For example:
- "How do I make an account?"
- "What's the process to sign up?"
- "Help me create my profile"
All these will get you the same helpful response!

### Q: What are quick replies?
**A:** Quick replies are suggested questions or topics that appear as buttons below the chatbot's message. Click them to instantly ask that question without typing.

### Q: Can I talk to a real person?
**A:** The chatbot is automated, but it provides comprehensive help. For issues requiring human assistance, contact Q'n Tea House directly through the contact information provided by the chatbot.

---

## 📱 Feature Questions

### Q: Does it remember my previous questions?
**A:** The chatbot maintains conversation history during your current session, but this is cleared when you close the chat or refresh the page.

### Q: Can I use it in different languages?
**A:** Currently, the chatbot only supports English. Multi-language support can be added in future updates.

### Q: Does it work offline?
**A:** The chatbot requires an internet connection to load initially, but once loaded, it works without additional network requests.

### Q: Why do I see a typing indicator?
**A:** The typing indicator (three bouncing dots) shows that the chatbot is "thinking" or processing your message. This creates a more natural, human-like conversation experience.

---

## 🎯 Account & Login Questions

### Q: Can the chatbot create an account for me?
**A:** No, the chatbot guides you through the account creation process, but you need to fill out the form yourself. It explains each step and requirement.

### Q: I forgot my password. Can the chatbot help?
**A:** Yes! The chatbot can explain that your telephone number IS your password in this system, and guide you through account recovery options.

### Q: Can the chatbot log me in?
**A:** No, but it can guide you to the login page and explain what information you need (full name and telephone number).

---

## 🧋 Feedback Questions

### Q: Can the chatbot submit feedback for me?
**A:** No, the chatbot helps you understand the feedback process, but you need to submit the actual feedback yourself through the feedback form.

### Q: What are feedback codes, and where do I get them?
**A:** The chatbot can tell you! Ask it "What are feedback codes?" and it will list the valid codes (qnteahouse, qnteafeedback) and where to find them.

### Q: Can I leave feedback without a code?
**A:** Yes! The chatbot can explain that you can submit general suggestions without a feedback code, though product-specific feedback requires one.

---

## 🔐 Privacy & Security

### Q: Is the chatbot secure?
**A:** Yes! The chatbot runs entirely in your browser and doesn't send any data to external servers. Your conversations are private.

### Q: Does it collect my personal information?
**A:** No. The chatbot doesn't collect, store, or transmit any personal information. It only helps you navigate the system.

### Q: Can other users see my chat?
**A:** No. Each chat session is private and only visible to you in your browser.

---

## 🐛 Troubleshooting

### Q: The chatbot isn't responding. What should I do?
**A:** Try these steps:
1. Refresh the page
2. Clear browser cache
3. Check browser console for errors (F12)
4. Try a different browser
5. Make sure JavaScript is enabled

### Q: The chat window looks broken. How do I fix it?
**A:** 
1. Clear your browser cache (Ctrl+Shift+Delete)
2. Refresh the page (Ctrl+R)
3. Check if there are any CSS conflicts
4. Try disabling browser extensions

### Q: Messages aren't displaying correctly.
**A:** This could be a CSS issue. Try:
1. Zooming to 100% (Ctrl+0)
2. Checking your browser's zoom settings
3. Updating your browser to the latest version

### Q: The chatbot doesn't understand my question.
**A:** Try:
1. Rephrasing your question
2. Using simpler language
3. Clicking a quick reply button for suggestions
4. Asking "Help" to see what topics are available

---

## 🚀 Advanced Questions

### Q: Can I integrate AI APIs like ChatGPT?
**A:** Yes! The code is structured to easily add API integration. See the "Future Enhancements" section in `CHATBOT_README.md`.

### Q: Can I add new topics to the knowledge base?
**A:** Yes! Edit the `initializeKnowledgeBase()` method in `chatbot.js` to add new keywords and responses.

### Q: Can I change the chatbot's personality?
**A:** Yes! Modify the response messages in `chatbot.js` to change the tone and personality.

### Q: Can I track chatbot usage?
**A:** Not currently, but you can add analytics by integrating with Google Analytics or a custom tracking system.

### Q: Can I export chat history?
**A:** This feature isn't built-in, but you could add it by creating an export function that saves the conversation history to a file.

---

## 📊 Performance Questions

### Q: Does the chatbot slow down my website?
**A:** No! The chatbot is lightweight (~25KB) and loads asynchronously using the `defer` attribute, so it doesn't block page rendering.

### Q: How fast does it respond?
**A:** Responses are instant since the knowledge base is local. There's a short delay (0.8s) with a typing indicator for a more natural feel.

### Q: Does it work on slow connections?
**A:** Yes! Once the initial JavaScript file is loaded, the chatbot works without additional network requests.

---

## 🎨 Design Questions

### Q: Can I change the color scheme?
**A:** Yes! Edit the CSS color values in the `injectStyles()` method in `chatbot.js`.

### Q: Can I move the chat button to a different position?
**A:** Yes! Modify the CSS `position`, `bottom`, and `right` properties in the `.chatbot-container` styles.

### Q: Can I use a different icon or emoji?
**A:** Yes! Change the emoji in the avatar sections:
```javascript
<div class="chatbot-avatar">🧋</div>
```
Replace 🧋 with any emoji or text you prefer.

### Q: Can I make the chat window bigger?
**A:** Yes! Modify the `width` and `height` properties in the `.chatbot-window` CSS class.

---

## 🔄 Updates & Maintenance

### Q: How do I update the chatbot?
**A:** Replace the `chatbot.js` file with the new version. Make sure to backup any customizations first.

### Q: Do I need to update it regularly?
**A:** No automatic updates are required. Update only when new features or fixes are released.

### Q: Can I add new features?
**A:** Yes! The code is modular and well-commented. You can add new methods, knowledge base entries, or UI elements.

---

## 📞 Support Questions

### Q: Where can I get help?
**A:** Check these resources in order:
1. This FAQ
2. `CHATBOT_README.md` - Complete documentation
3. `CHATBOT_SETUP.md` - Setup guide
4. Browser console for technical errors

### Q: Can I request new features?
**A:** Yes! While this is a standalone implementation, you can customize it yourself or have a developer add features based on the documentation provided.

### Q: Is there a demo I can try?
**A:** Yes! Open `chatbot-demo.html` in your browser to see all features in action without affecting your main system.

---

## 🎯 Best Practices

### Q: What's the best way to use the chatbot?
**A:** 
1. Start with a simple question
2. Use quick replies when available
3. Be specific in your questions
4. Try different phrasings if you don't get the right answer

### Q: How can I get the most accurate answers?
**A:** Ask questions that include key words like:
- "account", "create", "register" for account help
- "login", "sign in" for login help
- "feedback", "review", "rating" for feedback help

### Q: Should I use full sentences or keywords?
**A:** Both work! You can ask:
- "How do I create an account?" (full sentence)
- "create account" (keywords)
Both will give you the same helpful response.

---

## 🎉 Fun Facts

### Q: Why is the bot icon a bubble tea? 🧋
**A:** Because it's the Q'n Tea House system! The bubble tea emoji represents the brand and creates a friendly, approachable feel.

### Q: Why does it "type"?
**A:** The typing indicator makes the conversation feel more natural and human-like, creating a better user experience.

### Q: Can I change the bot's name?
**A:** Yes! Find "Q'n Tea Assistant" in the code and change it to whatever you like!

---

## 📚 Additional Resources

- **Full Documentation**: See `CHATBOT_README.md`
- **Setup Guide**: See `CHATBOT_SETUP.md`
- **Visual Guide**: See `CHATBOT_VISUAL_GUIDE.md`
- **Demo Page**: Open `chatbot-demo.html`
- **Source Code**: `chatbot.js` (well-commented)

---

## 🎊 Still Have Questions?

If your question isn't answered here:
1. Try asking the chatbot itself - it's quite helpful!
2. Check the documentation files
3. Review the source code comments
4. Test with the demo page

**Happy chatting! 🧋💬**
