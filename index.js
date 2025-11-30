import express from "express";
import { connectDB } from "./config/db.js";
import authRoutes from "./routes/auth.js";
import messageRoutes from "./routes/messageRoutes.js"
import { createServer } from "http";
import { Server } from "socket.io";
import cors from "cors";
import { setupSocket } from "./controller/socketController.js";

const app = express();
app.use(express.json());
app.use(cors({
  origin: "*",
  methods: ["GET", "POST"],
  allowedHeaders: ["Content-Type"]
}));
connectDB();
app.use("/", authRoutes);
app.use("/",messageRoutes);


const server = createServer(app);
const io = new Server(server, {
  cors: { origin: "*", methods: ["GET", "POST"] },
});


io.on("connection", (socket) => {
  setupSocket(socket, io);
});

const PORT = 7772;
server.listen(PORT, () => console.log(`Server running on http://localhost:${PORT}`));
