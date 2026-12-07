from collections import deque

class Queue:
    def __init__(self, max_size=15):
        self.queue = deque()  # Initialize an empty deque for the queue
        self.max_size = max_size  # Set a maximum size for the queue

    def enqueue(self, item):
        if self.size() < self.max_size:
            self.queue.append(item)
        else:
            raise ValueError("Queue is full")

    def dequeue(self):
        if not self.is_empty():
            return self.queue.popleft()  # Use popleft for efficient dequeue operation
        else:
            raise IndexError("Dequeue from an empty queue")

    def is_empty(self):
        return len(self.queue) == 0

    def size(self):
        return len(self.queue)
   
# Create one shared queue for the application
media_queue = Queue(max_size=15)