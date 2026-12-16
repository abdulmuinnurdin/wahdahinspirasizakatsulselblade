# Login and Account Security

This chapter explains how to log in to the application, what to do when you forget your
password, and how to enable **Two-Factor Authentication (2FA)** to make your account more secure.

> **Who can use it:** all users. Accounts are created by the administrator. The application
> does not offer self-registration.

## 1. Logging In

1. Open the application address in your browser.
2. Fill in **Email Address** with your account email.
3. Fill in **Password**.
4. Tick **Remember Me** if you use a personal computer, so you do not have to log in again every time you open the application. Do not tick it on a public or shared computer.
5. Click the **Login** button.
6. If it succeeds, you are taken to the **Dashboard** page.

> **First login:** if a page asks you to verify your email, open your email inbox and click
> the verification link sent by the application. Then log in again.

## 2. Forgot Password

1. On the login page, click the **Password** link in the text *"Remind Password"* at the bottom.
2. Fill in your account email address, then send it.
3. Open your email and click the reset password link.
4. Enter the new password twice, then save.
5. Log in with the new password.

## 3. Logging In with Two-Factor Authentication (2FA)

If 2FA is enabled on your account, the **Two-Factor Verification** page appears after you enter
your email and password.

1. Fill in the **Verification Code** (6 digits):
   - If you use an **Authenticator App**, open the app on your phone and copy the code shown for this application.
   - If you use **Email Code**, open your email and copy the code that was sent. If the email has not arrived, click **Resend code**.
2. Click **Login**.

**Cannot access your phone or email?**

1. Click **Use a recovery code**.
2. Enter one of the recovery codes you saved when enabling 2FA (format `XXXX-XXXX`).
3. Click **Login**.

Each recovery code can be used **only once**.

## 4. Enabling Two-Factor Authentication (2FA)

1. Click the person icon in the top right corner, then choose **Profile**.
2. Find the **Two-Factor Authentication (2FA)** section.
3. Choose one of the methods:

### a. With an Authenticator App (recommended)

1. Click **Enable via Authenticator App**.
2. Open Google Authenticator (or a similar app) on your phone, then scan the QR code shown.
   If you cannot scan it, enter the text code shown below the QR code manually.
3. Enter the 6-digit code shown in the app into the **Enter the code to confirm** field.
4. Click **Confirm & Enable**.

### b. By Email

1. Click **Enable via Email**.
2. Open your email and copy the verification code that was sent.
3. Enter the code into the **Enter the code to confirm** field.
4. Click **Confirm & Enable**.

After 2FA is enabled, the application shows your **recovery codes**. **Copy them and keep them
in a safe place** (for example, write them in a notebook or a password manager). These codes
**will not be shown again**.

## 5. Regenerating Recovery Codes

Do this if you lost your recovery codes or have almost used them all.

1. Open **Profile** → the **Two-Factor Authentication (2FA)** section.
2. Click **Regenerate Recovery Codes**, then confirm.
3. Save the new codes. The old codes stop working automatically.

## 6. Logging Out

Click the **power** icon in the top right corner, or click the person icon and choose **Logout**.
Always log out when you use a shared computer.

## If an Error Message Appears

| Message | Cause | What to do |
|---|---|---|
| These credentials do not match our records | Wrong email or password | Check again and make sure Caps Lock is off. If it still fails, use **Remind Password** |
| Too many login attempts. Please try again in ... seconds | Many failed logins in a short time | Wait a few minutes, then try again |
| The verification code is invalid or has expired | Wrong or expired code | Enter the latest code. For email codes, click **Resend code** |
| Asked to verify your email | The account email is not verified yet | Click the verification link in your email |
