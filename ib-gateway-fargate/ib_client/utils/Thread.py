import logging
import threading
import traceback


class Thread:
    def __init__(self, target, message=None):
        self.logger = logging.getLogger(self.__class__.__name__)
        self.thread = None
        self.target = target
        self.message = message

    def start(self):
        try:
            if self.thread is None or not self.thread.is_alive():
                self.logger.debug(
                    f"Starting {self.message or self.target.__name__} activity started."
                )
                self.thread = threading.Thread(
                    target=self.target, daemon=True, name=self.message
                )
                self.thread.start()
                self.logger.debug(
                    f"Thread for {self.message or self.target.__name__} activity started."
                )
        except:
            output = "\n------------- Error -------------\n"
            if self.message:
                output += f">>> Failed to start {self.message} activity.\n"
            else:
                output += ">>> Failed to start thread.\n"
            output += f"{e}"
            output += "---------------------------------\n"
            self.logger.error(output)
            self.logger.error(traceback.format_exc())
