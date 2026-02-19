"""Example plugin showing how to extend the app without touching main code."""


def register(app):
    def health_command(_args, _app):
        return {"status": "ok", "module": "sample_extension"}

    app.register_command("health", health_command)
