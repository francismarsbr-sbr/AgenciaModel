import { useEffect, useRef, useState } from 'react';
import { AnimatePresence, motion } from 'framer-motion';

type FloatingEmoji = { id: number; emoji: string; x: number };

export function useFloatingEmojis() {
  const [items, setItems] = useState<FloatingEmoji[]>([]);
  const idRef = useRef(0);

  const push = (emoji: string) => {
    const id = ++idRef.current;
    const x = 10 + Math.random() * 80;
    setItems((prev) => [...prev, { id, emoji, x }]);
    setTimeout(() => setItems((prev) => prev.filter((i) => i.id !== id)), 2800);
  };

  return { items, push };
}

export function FloatingEmojiLayer({ items }: { items: FloatingEmoji[] }) {
  return (
    <div className="emoji-layer" aria-hidden>
      <AnimatePresence>
        {items.map((item) => (
          <motion.span
            key={item.id}
            className="emoji-float"
            style={{ left: `${item.x}%` }}
            initial={{ opacity: 0, y: 40, scale: 0.6 }}
            animate={{ opacity: 1, y: -180, scale: 1.2 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 2.4, ease: 'easeOut' }}
          >
            {item.emoji}
          </motion.span>
        ))}
      </AnimatePresence>
    </div>
  );
}
