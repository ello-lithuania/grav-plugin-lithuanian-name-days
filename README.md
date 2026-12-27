# Lithuanian Name Days Plugin

The **Lithuanian Name Days** plugin for [Grav CMS](https://getgrav.org/) shows whose name day it is in Lithuania today and, if you want, on the next days.

In Lithuania every day of the year has its names, and people greet each other on their name day much like on a birthday. The names for all 366 days come with the plugin, so nothing is loaded from other servers and visitors are not tracked.

> **Today, 24 June**
> Eiviltas, Janina, Jonas …

## Installation

With the Grav Package Manager (once the plugin is listed there):

    bin/gpm install lithuanian-name-days

By hand: download the zip file from the [releases](https://github.com/ello-lithuania/grav-plugin-lithuanian-name-days/releases), unpack it in `/your/site/grav/user/plugins` and rename the folder to `lithuanian-name-days`.

## Usage

In a theme template:

```twig
{{ lt_name_days() }}
{{ lt_name_days({days: 3, limit: 5, language: 'lt'}) }}
```

In page content, with the [Shortcode Core](https://github.com/getgrav/grav-plugin-shortcode-core) plugin installed:

```
[lt-name-days /]
[lt-name-days days="3" limit="5" show_date="0" language="lt" /]
```

The Twig function also works in page content when Twig processing is on for that page.

The result is a plain definition list without any styles, so it takes the look of your theme. Use the class `lt-name-days` for your own CSS:

```html
<dl class="lt-name-days">
  <dt>Today, <time datetime="2026-12-28">28 December</time></dt>
  <dd lang="lt">Ema, Ingeborga, …</dd>
</dl>
```

### Your own markup

Two more functions are meant for theme templates:

```twig
{% for day in lt_name_days_list(7) %}
  {{ day.date|date('m-d') }}: {{ day.names|join(', ') }}
{% endfor %}

{{ lt_name_day_dates('Jonas')|join(', ') }} {# 06-24 #}
```

## Configuration

Copy `user/plugins/lithuanian-name-days/lithuanian-name-days.yaml` to `user/config/plugins/lithuanian-name-days.yaml` and change the copy, or use the Admin plugin.

```yaml
enabled: true
days: 1          # days to show, 1 to 7
limit: 0         # most names a day, 0 shows all
show_date: true  # show the date
language: ''     # language of the labels: en, lt or '' for the language of the site
```

Options given in the function or in the shortcode go before these settings.

## Caching and time zone

Grav caches page content, and a cached "today" would be wrong after midnight. That is why `lt_name_days()` and the shortcode leave only a marker in the content, and the names are added when the page is sent. You do not need to turn the cache off.

- `lt_name_days_list()` returns the names right away. In page content they are cached with the page, so use it in theme templates.
- If a CDN or a proxy keeps whole pages, a page can show the previous day until that copy expires.
- "Today" follows the time zone in `system.yaml` (`timezone: Europe/Vilnius`).

## Tests

    php tests/run.php

## Name-day data and license

The code is under the [MIT license](LICENSE).

The names in `data/namedays.json` were compiled by [dovanasuvardu.lt](https://dovanasuvardu.lt/vardadieniai/), a Lithuanian shop of gifts with a name, from the Lithuanian Wikipedia. They are under [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/). Calendars differ a little, so a name may be on another day in a printed one. To correct a name, open an [issue](https://github.com/ello-lithuania/grav-plugin-lithuanian-name-days/issues).
