# Posting published posters to X

When an approver presses **Publish** on `pendingActivities.php`, the website also posts the poster to the organisation's X account (@hinduupm). The post has the poster image and a short Tamil caption: the title, place, date, description and `#HinduUPM`.

- If X is down or refuses the post, the activity is still published on the website. The approval page then shows it under "Published, but not posted to X" with a **Post to X again** button.
- Each poster is posted at most once, even if two approvers press Publish together.
- Activities that were published before this was turned on are never posted.

## Daily quotes and festival wishes

A daily message or quote card, or festival or special-day wishes, can be emailed to hinduupm.updates@gmail.com the same way as a poster. Put the word **quote** or **wishes** in the email subject (for example "quote" or "Pongal wishes"); without it, Claude decides from the image. A **quote** already carries its message in the image, so its caption is only `#TempleDivineMessage` and the details from the image's header strip: the Tamil date and weekday, any special day such as பௌர்ணமி or பிரதோஷம், and the date, for example `#TempleDivineMessage` / `25 கார்த்திகை வெள்ளிக்கிழமை | 11.12.2026`. If an image has no header, today's calculated Tamil date is used. For **wishes**, Claude writes a Tamil caption from the image; if you type text in the email body, that text is used instead. The approvers get an email with the caption and a link. On the approval page, under **Quotes and wishes for X**, check or edit the caption and press **Post to X** (the hashtags are added at the end), or **Reject**. These never appear on the website, and the same image is never posted twice. If posting fails, the item stays on the page with the reason so you can try again.

## Cost

X charges per request from prepaid credits, with no subscription. A post with a photo costs about $0.015 (about ₹1.5) and the image upload a little more, so one post a day is roughly $1 a month. A post that contains a link costs about $0.20, so the caption leaves the website link out unless you set `'include_link' => true`. Prices: https://docs.x.com/x-api/getting-started/pricing

Do these steps once, in order.

## 1. Database

Open phpMyAdmin and run `migration_x.sql`. If you ran it before the quotes and wishes feature was added, run only its last part (the `CREATE TABLE x_messages` statement).

## 2. X developer app

1. Sign in to https://console.x.com with the **@hinduupm** account and accept the developer agreement. Describe the use as something like: "Post photos of our organisation's own published community activities to our own account, about once a day."
2. Buy a small amount of credit (for example $5) under billing, and set a monthly spending limit so it can never cost more than you expect.
3. Create a new app (name it, for example, "hinduupm website").
4. Open the app's **User authentication settings** and set:
   - App permissions: **Read and write**.
   - Type of app: **Web App, Automated App or Bot** (a confidential client).
   - Callback URI / Redirect URL: `https://hinduupm.org/connect_x.php` (exactly this, with no slash at the end).
   - Website URL: `https://hinduupm.org`
   - Save.
5. Under **Keys and tokens**, find the **OAuth 2.0 Client ID and Client Secret**. Copy both. The secret is shown only once; if you lose it, regenerate it and update the config.

You don't need the Bearer Token, API Key or Access Token. X turned off OAuth 1.0a for new apps, so the site uses OAuth 2.0.

## 3. Config

In `hinduupm_config.php` on the server, add the `x` section from `config.example.php`:

```php
'x' => [
    'enabled'       => true,
    'client_id'     => 'paste the Client ID',
    'client_secret' => 'paste the Client Secret',
    'hashtags'      => '#HinduUPM',
    'include_link'  => false,
],
```

Keep the secret only in this file, never in git.

## 4. Connect the account

1. In the same browser, sign in to x.com as **@hinduupm** (not a personal account).
2. Open https://hinduupm.org/connect_x.php, log in with the website admin login, and press **Connect X account**.
3. X asks whether to allow the app. Press **Authorize app**. You come back to the page, which should say "Connected to @hinduupm".

This is needed only once. The website renews its access by itself. Connect again only if the page shows a "not connected" error, or after you change the app's permissions or keys.

## Trying it

Publish the next poster as usual. The message at the top should say "Published. Posted to X." and the post should appear on https://x.com/hinduupm.

If it says "Not posted to X", the reason is shown next to it and in the `x_error` column. Common ones:

- 401 or "not connected": open `connect_x.php` and connect again.
- 402 or a credits message: add credit in the developer console.
- 403: check that app permissions are **Read and write**, then connect again.

To stop posting at any time, set `'enabled' => false` in the config.
