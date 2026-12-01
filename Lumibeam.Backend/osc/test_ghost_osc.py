from pythonosc.udp_client import SimpleUDPClient

# Ghost Arcade OSC connection
client = SimpleUDPClient("127.0.0.1", 8000)

# Trigger Deck A, Layer 1, Clip 1
client.send_message("/ghost/vj/a/layer/1/clip/1", 1)

print("OSC message sent to Ghost Arcade!")