let globalPage = 1;

async function loadGlobalMessages() {
    const res = await fetch(`http://localhost:7772/getGlobalMessages?page=${globalPage}`);
    const messages = await res.json();

    const chatBox = document.getElementById("chat");

    messages.forEach(msg => {
        const msgEl = document.createElement("div");
        msgEl.classList.add("message");
        
        if (msg.sender === loggedInUser) {
            msgEl.classList.add("user");
            msgEl.innerText = `You: ${msg.text}`;
        } else {
            msgEl.classList.add("other");
            msgEl.innerText = `${msg.sender}: ${msg.text}`;
        }

        chatBox.appendChild(msgEl);
    });

    chatBox.scrollTop = chatBox.scrollHeight;
}


document.getElementById("chat").addEventListener("scroll", async () => {
    const chatBox = document.getElementById("chat");

    if (chatBox.scrollTop === 0) {
        globalPage++;
        await loadGlobalMessages();
    }
});
