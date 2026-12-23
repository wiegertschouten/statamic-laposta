# Statamic Laposta

Connect a Statamic form to a Laposta mailing list. Map form fields to contact details and choose when to subscribe someone, for example when they tick a newsletter checkbox. Existing contacts are updated and unsubscribed contacts stay unsubscribed.

![Laposta connector in Statamic with a newsletter list and mapped contact fields](docs/connector.png)

## Installation

Requires Statamic 6.44 or later in the 6.x series.

```sh
composer require wiegertschouten/statamic-laposta
```

Set `LAPOSTA_API_KEY` in your `.env` file. In the Control Panel, open a form and choose **Connect → Laposta → Add connection**.

English is the default language. A Dutch translation is included for users of Laposta, a Dutch email marketing service.

This add-on is not affiliated with Laposta.
