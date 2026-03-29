#!/bin/bash

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "🔒 Generating self-signed SSL certificates..."

openssl req -x509 -nodes -days 365 \
    -newkey rsa:2048 \
    -keyout "$SCRIPT_DIR/server.key" \
    -out "$SCRIPT_DIR/server.crt" \
    -subj "/C=TN/ST=Sousse/L=Sousse/O=ISSAT/OU=FIA3-GL/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"

echo "✅ Certificates generated:"
echo "   - $SCRIPT_DIR/server.crt"
echo "   - $SCRIPT_DIR/server.key"
echo ""
echo "⚠️  These are self-signed certificates for development only."
echo "   Use proper certificates (Let's Encrypt) in production."
