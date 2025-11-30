import express from "express";
import Message from "../models/Message.js";

const router = express.Router();

router.get("/getGlobalMessages", async (req, res) => {
  res.setHeader("Access-Control-Allow-Origin", "*");
  try {
    const page = parseInt(req.query.page) || 1;  
    const limit = 15; 

    const skip = (page - 1) * limit;

    const msgs = await Message.find({ isGlobal: true })
      .sort({ timestamp: -1 })  // newest first
      .skip(skip)
      .limit(limit);

    res.json(msgs);
  } catch (err) {
    res.status(500).json({ error: "Failed to load messages" });
  }
});

export default router;
