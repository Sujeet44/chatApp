// config/db.js
import mongoose from "mongoose";

const MONGO_URL = "mongodb+srv://sujeet123:sujeet123@cluster0.esrcjqv.mongodb.net/chatApp?retryWrites=true&w=majority";

export async function connectDB() {
  try {
    await mongoose.connect(MONGO_URL);
    console.log("MongoDB Connected Successfully");
  } catch (error) {
    console.error("MongoDB Connection Error:", error.message);
    process.exit(1); // stop app if DB fails
  }
}
