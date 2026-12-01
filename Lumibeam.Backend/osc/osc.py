from pythonosc.udp_client import SimpleUDPClient

#Ghost Arcade connection settings 
GHOST_ARCADE_IP = "127.0.0.1"
GHOST_ARCADE_PORT = 8000

#create OSC client for Ghost Arcade
osc_client = SimpleUDPClient(GHOST_ARCADE_IP, GHOST_ARCADE_PORT)

def trigger_ghost_arcade_event(address: str):
    """
    Trigger an event in Ghost Arcade via OSC.
    """
    osc_client.send_message(address, 1)  # Sending a value of 1 to trigger the event

    return {"message": f"Triggered Ghost Arcade event at address: {address}"}

