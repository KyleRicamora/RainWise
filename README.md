# RainWise: Smart Weather Advisory App

ITE 119 Activity: Build Your Own App with PSGC + Open-Meteo

Group: Gammad, Richmund Joshua; Peña, Jhanika Mhae; Ricamora, Kyle Christian

## What the app does and who it is for

RainWise is for farmers and plant owners in Region II (Cagayan Valley). It answers one question: **"Should I water my crops today, or will it rain in the next 3 days?"**

1. The user picks a province and a city or municipality (PSGC API).
2. The town name is sent to the Open-Meteo Geocoding API to get its latitude and longitude.
3. Those coordinates are sent to the Open-Meteo Forecast API for the 3-day daily forecast.
4. A day counts as rainy when the chance of rain is at least 50% **and** at least 1.0 mm of rain is forecast.
5. If any of the 3 days is rainy, RainWise says **"Rain expected. No watering needed."** Otherwise it says **"Water your crops."**

Users can save locations. A scheduled command checks every saved location at 6:00 AM and records a rain alert on the Notifications page when rain is coming.

## How to run it

Requirements: PHP 8.5, Composer, Node.js and npm. No API keys are needed.

Quick setup (runs every step below in one go):

```
composer run setup
php artisan serve
```

Or step by step:

```
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate
php artisan serve
```

Open http://127.0.0.1:8000

### Daily rain alerts

```
php artisan rainwise:check
php artisan schedule:work
```

The first command checks all saved locations once. The second keeps the scheduler running so the check happens every day at 6:00 AM.

### Tests

```
php artisan test
```

Every test uses `Http::fake()` and `Http::preventStrayRequests()` (set in `tests/TestCase.php`), so the tests never call the internet.

## The API chain

```
PSGC province code -> PSGC cities-municipalities -> town name
town name + province name -> Open-Meteo Geocoding -> latitude, longitude
latitude, longitude -> Open-Meteo Forecast (daily) -> watering advice
```

The geocoder can return several places with the same name (for example, there is a Solana in Cagayan and one in Misamis Oriental). RainWise keeps only results where `admin1` is "Cagayan Valley" and prefers the one whose `admin2` contains the selected province. It also removes "City of", " City" and anything in parentheses from PSGC names before searching (for example, "City of Tuguegarao" becomes "Tuguegarao").

## Endpoints called and caching

Base URLs are in `config/services.php`. All API calls live in `app/Services` (`Psgc`, `OpenMeteo`, `RainAdvisor`) and are wrapped in `Cache::remember`.

| API | Endpoint | Used for | Cache | Why |
|---|---|---|---|---|
| PSGC | `/regions/020000000/provinces/` | Province list for Region II | 1 day | Official place lists almost never change |
| PSGC | `/provinces/{code}/cities-municipalities/` | Towns of the selected province | 1 day | Same reason; also reused to validate codes |
| Open-Meteo Geocoding | `/v1/search?name=...&countryCode=PH` | Town name to latitude and longitude | 7 days | A town's coordinates do not move |
| Open-Meteo Forecast | `/v1/forecast?daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max&forecast_days=3&timezone=Asia/Manila` | 3-day rain forecast | 30 minutes | Forecasts update through the day, but a farmer does not need data fresher than half an hour, and it keeps us polite to the free API |

Failed calls are never cached, so the next request tries again.

## What is new compared to the class demo

- Uses the **daily** forecast (`precipitation_probability_max`, `precipitation_sum`, `weather_code`, min and max temperature) instead of current weather.
- Answers a new question: water now, or wait for the rain?
- Saved locations with a migration and model, a daily scheduled check and rain alert notifications.
- Own JSON endpoint: `GET /api/advisory?province=021500000&municipality=021529000`

## Validation and errors

- Province and municipality codes are only accepted if they are in the PSGC lists (`Rule::in`).
- If PSGC or Open-Meteo is slow (10 second timeout) or fails, the page shows a clear message instead of an error page.
- If the geocoder cannot find the town, the page asks the user to choose a nearby town.
- The JSON endpoint returns 422 for bad input, 404 for a place the geocoder cannot find and 503 when an API fails.

## Screenshots

1. Main result: `screenshots/result.png`
2. Error state: `screenshots/error.png`
3. Passing tests: `screenshots/tests.png`

## Credits

- Weather data by [Open-Meteo.com](https://open-meteo.com/) (CC BY 4.0)
- Location data from the [PSGC API](https://psgc.gitlab.io/api/), based on the Philippine Standard Geographic Code of the Philippine Statistics Authority
