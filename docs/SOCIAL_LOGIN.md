# Social Login & OTP Integration

## Social Login (Recommended)
Install a plugin like Nextend Social Login or miniOrange Social Login. Configure providers:
- Google: create OAuth client in Google Cloud Console, set redirect URI to your site.
- Facebook: create an app in Facebook Developer console.
- LinkedIn: create an app and set OAuth redirect URL.

## OTP via Twilio
1. Create a Twilio account, buy a number or use a verified sender.
2. Set options in WP Admin (key names: lab_twilio_sid, lab_twilio_token, lab_twilio_from).
3. Use the REST endpoints:
   - POST /wp-json/labmarket/v1/otp/send { phone }
   - POST /wp-json/labmarket/v1/otp/verify { phone, otp }

For production, implement rate-limiting and store OTPs securely (use hashed OTPs).
