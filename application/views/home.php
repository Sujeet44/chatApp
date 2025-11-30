<!DOCTYPE html>
<html>

<head>
  <title>ChatApp Home</title>
  <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
  <script src="https://cdn.socket.io/4.7.2/socket.io.min.js"></script>
</head>

<body>
  <!-- Navbar -->
  <div class="navbar">
    <div class="logo">ChatApp</div>
    <ul>
      <li><a href="#" id="openGlobal">Group Chat</a></li>

      <li>Welcome, <?= $this->session->userdata('username') ?></li>
      <li><a href="<?= site_url('auth/logout') ?>">Logout</a></li>
    </ul>
  </div>

  <!-- Chat container -->
  <div class="chat-container">
    <!-- Sidebar for online users -->
    <div class="user-list" id="userList">
      <h3>Online Users</h3>
    </div>


    <!-- Chat area -->
    <div class="chat-box">
      <div id="chatHeader" class="chat-header">
        <!-- <img src="https://cdn-icons-png.flaticon.com/256/149/149071.png" alt="" style="width: 52px;height: 45px; padding-right: 20px;"> -->
        Select a user to chat
      </div>
      <div id="chat"></div>
      <div class="input-area">
        <input id="message" type="text" placeholder="Type a message...">
        <button id="send">Send</button>
      </div>
    </div>
  </div>


  <script>
    const loggedInUser = "<?= $this->session->userdata('username'); ?>";
    const socket = io("http://localhost:7772", { auth: { username: loggedInUser } });

    let selectedUser = null; 
    let currentRoom = null;  

    // Handle online user list
    socket.on("userList", (users) => {
      const userListEl = document.getElementById("userList");
      userListEl.innerHTML = "<h3>Online Users</h3>";

      const filteredUsers = users.filter(u => u !== loggedInUser);

      if (filteredUsers.length === 0) {
        const userEl = document.createElement("div");
        userEl.textContent = "No user is online";
        userListEl.appendChild(userEl);
        return;
      }

      filteredUsers.forEach(username => {
        const userEl = document.createElement("div");
        userEl.classList.add("user-item");
        userEl.textContent = username;

        userEl.onclick = () => {
          selectedUser = username;
          currentRoom = [loggedInUser, selectedUser].sort().join("_");

          // Remove highlight from all users
          userListEl.querySelectorAll(".user-item").forEach(u => {
            u.classList.remove("user-selected");
          });

          // Add highlight to clicked one
          userEl.classList.add("user-selected");

          // Update chat header
          document.getElementById("chatHeader").innerText = `Chat with ${username}`;

          document.getElementById("chat").innerHTML = "";

          // Join room
          socket.emit("joinRoom", { selectedUser });
        };

        userListEl.appendChild(userEl);
      });
    });


    // Load previous messages for the room
    socket.on("loadMessages", (messages) => {
      const chatBox = document.getElementById("chat");
      chatBox.innerHTML = "";
      // console.log(messages);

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
    });


    // Send message
    document.getElementById("send").addEventListener("click", () => {
      const msgInput = document.getElementById("message");
      const message = msgInput.value.trim();

      if (!selectedUser) {
        alert("Please select a user to chat with.");
        return;
      }
      if (!message) return;

      if (selectedUser === "GLOBAL") {
        socket.emit("publicMessage", message);

        // Private Chat
      } else {
        socket.emit("privateMessage", { toUser: selectedUser, message });
      }
      msgInput.value = "";
    });


    // Send message on Enter key
    document.getElementById("message").addEventListener("keypress", (e) => {
      if (e.key === "Enter") {
        document.getElementById("send").click();
      }
    });


    // Receive new private message
    socket.on("privateMessage", ({ from, message }) => {
      // console.log(from);

      if (from !== selectedUser && from !== loggedInUser) return; // ignore messages from other rooms

      const chatBox = document.getElementById("chat");
      const msgEl = document.createElement("div");
      msgEl.classList.add("message");

      if (from === loggedInUser) {
        msgEl.classList.add("user");
        msgEl.innerText = `You: ${message}`;
      } else {
        msgEl.classList.add("other");
        msgEl.innerText = `${from}: ${message}`;
      }

      chatBox.appendChild(msgEl);
      chatBox.scrollTop = chatBox.scrollHeight;
    });


    // Event listener for globol chat
    document.getElementById("openGlobal").onclick = () => {
      selectedUser = "GLOBAL";
      currentRoom = "global_room";

      document.getElementById("chatHeader").innerText = "🌍 Global Chat";

      document.getElementById("chat").innerHTML = "";

      globalPage = 1;

      socket.emit("joinGlobal");
      loadGlobalMessages();
    };


    // Receive public message
    socket.on("publicMessage", ({ from, message }) => {

      if (selectedUser !== "GLOBAL") return;

      const chatBox = document.getElementById("chat");

      const msgEl = document.createElement("div");
      msgEl.classList.add("message");

      if (from === loggedInUser) {
        msgEl.classList.add("user");
        msgEl.innerText = `You: ${message}`;
      } else {
        msgEl.classList.add("other");
        msgEl.innerText = `${from}: ${message}`;
      }

      chatBox.appendChild(msgEl);
      chatBox.scrollTop = chatBox.scrollHeight;
    });



    let globalPage = 1;
    let loadingGlobal = false;


    async function loadGlobalMessages() {
      if (loadingGlobal) return;
      loadingGlobal = true;

      try {
        const res = await fetch(`http://localhost:7772/getGlobalMessages?page=${globalPage}`);
        const messages = await res.json();
        // console.log(messages);

        if (messages.length === 0) return;

        const chatBox = document.getElementById("chat");

        let oldScrollHeight = chatBox.scrollHeight;

        messages.forEach(msg => {
          const msgDiv = document.createElement("div");
          msgDiv.classList.add("message");
          if (msg.sender === loggedInUser) {
            msgDiv.classList.add("user");
            msgDiv.innerText = `You: ${msg.text}`;
          } else {
            msgDiv.classList.add('other');
            msgDiv.innerHTML = `<strong>${msg.sender}:</strong> ${msg.text}`;
          }

          chatBox.prepend(msgDiv);
        });

        // First page → scroll to bottom
        if (globalPage === 1) {
          setTimeout(() => {
            chatBox.scrollTop = chatBox.scrollHeight;
          }, 50);
        } else {
          // maintain scroll position when loading old messages
          setTimeout(() => {
            chatBox.scrollTop = chatBox.scrollHeight - oldScrollHeight;
          }, 50);
        }

        globalPage++;
      } catch (err) {
        console.error(err);
      }

      loadingGlobal = false;
    }



    document.getElementById("chat").addEventListener("scroll", function () {
      if (this.scrollTop === 0 && selectedUser=="GLOBAL") {
        loadGlobalMessages(); // load older messages
      }
    });


  </script>

</body>

</html>