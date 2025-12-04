from flask import Flask, request, jsonify, render_template



app = Flask(__name__)

@app.route('/webhook', methods=['POST'])
def index():
    data = request.get_json()
    message_type = data.get("message_type")
    conversation_id = data.get("conversation", {}).get("id")
    contact_id = str(
        data.get("sender", {}).get("id") or data.get("contact", {}).get("id")
    )
    message = data.get("content", "")
    event = data.get("event", "")


    attachments = data.get("attachments", [])
    has_text = bool(message and message.strip())
    has_attachment = bool(attachments)

    print(f"Message Type: {message_type}")
    print(f"Conversation ID: {conversation_id}")
    print(f"Contact ID: {contact_id}")
    print(f"Message: {message}")
    print(f"Event: {event}")
    print(f"Attachments: {attachments}")
    print(f"Has Text: {has_text}")
    print(f"Has Attachment: {has_attachment}")

    return jsonify({"status": "success"}), 200




if __name__ == '__main__':
    app.run(host='127.0.0.1', port=5000, debug=True)
 