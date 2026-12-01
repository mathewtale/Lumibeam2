from media_qeue import Queue

my_queue = Queue(max_size=3)

my_queue.enqueue("image1.png")
my_queue.enqueue("image2.png")
my_queue.enqueue("image3.png")

print("Queue size:", my_queue.size())

print("Next image:", my_queue.dequeue())

print("Queue size:", my_queue.size())
