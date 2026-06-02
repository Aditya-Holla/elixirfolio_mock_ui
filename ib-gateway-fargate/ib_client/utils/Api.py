import sys
import requests
from ib_client.utils.Logger import logger

from ib_client.utils.Env import API_PREFIX_URL, API_DOMAIN


class Api:
    _state = {}

    def __new__(cls, *args, **kwargs):
        obj = super(Api, cls).__new__(cls, *args, **kwargs)
        obj.__dict__ = cls._state
        return obj

    def __init__(self, options=None):
        self.headers = {
            "Accept": "application/json",
            "Content-Type": "application/json",
        }
        self.apiPrefix = API_PREFIX_URL

    def setAuthorizationHeader(self, authToken):
        self.headers["Authorization"] = f"Bearer {authToken}"

    def request(self, method, url, json=None) -> requests.Response:
        try:
            full_url = self.apiPrefix + url
            response = requests.request(
                method=method, url=full_url, json=json, headers=self.headers,
                allow_redirects=False  # Don't follow redirects - stay within Docker network
            )

            # Log redirects (3xx) - they may indicate URL issues
            if 300 <= response.status_code < 400:
                logger.warning(f">>> {method.upper()} {full_url} returned redirect {response.status_code}")
                logger.warning(f">>> Redirect Location: {response.headers.get('Location', 'No Location header')}")

            if response.status_code >= 400:
                logger.error(
                    f">>> {method.upper()} {full_url} request failed with status {response.status_code}."
                )
                logger.error(f">>> Response text: {response.text}")
                logger.error(f">>> Response header: {response.headers}")

            return response
        except Exception as e:
            full_url = self.apiPrefix + url
            logger.error(f">>> API Request failed: {method.upper()} {full_url}")
            logger.error(f">>> Error: {e}")
            logger.error(sys.exc_info())
            return None

    def get(self, url, json=None) -> requests.Response:
        return self.request("get", url, json)

    def post(self, url, json=None) -> requests.Response:
        return self.request("post", url, json)

    def put(self, url, json=None) -> requests.Response:
        return self.request("put", url, json)

    def patch(self, url, json=None) -> requests.Response:
        return self.request("patch", url, json)

    def delete(self, url, json=None) -> requests.Response:
        return self.request("delete", url, json)


api = Api()
