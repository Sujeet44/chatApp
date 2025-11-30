import Message from "../models/Message.js";

let onlineUsers = {};

export const setupSocket = (socket, io) => {
  const { username } = socket.handshake.auth;
  socket.username = username || socket.id;
  onlineUsers[socket.username] = socket.id;

  // Send online users to everyone
  io.emit("userList", Object.keys(onlineUsers));

  // Private chat
  socket.on("joinRoom", async ({ selectedUser }) => {
    if (!selectedUser) return;

    const room = [socket.username, selectedUser].sort().join("_");
    socket.join(room);

    try {
      const messages = await Message.find({ room }).sort({ timestamp: 1 });
      socket.emit("loadMessages", messages);
    } catch (err) {
      console.error(err);
    }
  });

  socket.on("privateMessage", async ({ toUser, message }) => {
    if (!toUser || !message) return;

    const room = [socket.username, toUser].sort().join("_");

    try {
      await Message.create({ sender: socket.username, receiver: toUser, text: message, room });
      io.to(room).emit("privateMessage", { from: socket.username, message });
    } catch (err) {
      console.error(err);
    }
  });

  // Global chat
  socket.on("joinGlobal", () => {
    socket.join("global_room");
  });

  socket.on("publicMessage", async (message) => {
    const from = socket.username;
    io.to("global_room").emit("publicMessage", { from, message });

    try {
      await Message.create({
        sender: from,
        text: message,
        room: "global_room",
        receiver: "ALL",
        isGlobal: true,
      });
    } catch (err) {
      console.error(err);
    }
  });

  socket.on("disconnect", () => {
    delete onlineUsers[socket.username];
    io.emit("userList", Object.keys(onlineUsers));
  });
};
