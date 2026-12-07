from media_queue import Queue

my_queue = Queue(max_size=3)

my_queue.enqueue("image1.png")
my_queue.enqueue("image2.png")

print("Queue size:", my_queue.size())

next_image = my_queue.dequeue()

print("Next image:", next_image)
print("Queue size:", my_queue.size())
