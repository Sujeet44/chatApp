import mongoose from "mongoose";

const messageSchema = new mongoose.Schema({
  sender: { type: String, required: true },
  receiver: { type: String, required: true }, // private message target
  text: { type: String, required: true },
  room: { type: String, required: true },     // room name for private chat
  isGlobal: { type: Boolean, default: false },
  timestamp: { type: Date, default: Date.now }
});

export default mongoose.model("Message", messageSchema);
