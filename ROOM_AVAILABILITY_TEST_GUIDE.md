# Room Availability & Booking Validation Test Guide

This guide covers the availability API and the admin Reservation CRUD API. Use your local Laravel server unless you have deployed the latest code and migrations to Render.

## 1. Start the application

Make sure MySQL is running and `.env` points to the `hotel_reservation` database. Then run:

```bash
php artisan migrate
php artisan serve
```

The local base URL is `http://127.0.0.1:8000`.

## 2. Get an admin Bearer token

In Postman, send a `POST` request to `/api/login` with the credentials of an existing admin account. Copy the token returned by the API.

For all `/api/admin/reservations` requests, set **Authorization → Bearer Token** to that token. The public availability endpoint does not require a token.

## 3. Check availability

Send:

```http
GET http://127.0.0.1:8000/api/rooms/availability?check_in_date=2030-06-10&check_out_date=2030-06-13&guests=2&room_type=STD
```

Expected: `200 OK`, with matching rooms in `data` and the dates/count in `meta`. `room_type` accepts a room type code or name. `guests` filters by minimum room capacity.

To check availability while editing an existing reservation, add `&reservation_id=1` using that reservation's ID. Its own booking will be excluded from the overlap check.

## 4. Create a reservation

Send `POST http://127.0.0.1:8000/api/admin/reservations` with **Body → raw → JSON**:

```json
{
  "room_id": 1,
  "check_in_date": "2030-06-10",
  "check_out_date": "2030-06-13",
  "status": "pending"
}
```

Expected: `201 Created`. The response includes `total_price`, calculated from the room rate and number of nights. Use a real room ID that is available, ready for housekeeping, and belongs to an active room type.

## 5. Verify overlap protection

Send the same create request again for the same room and overlapping dates.

Expected: `422 Unprocessable Entity`, with a validation error on `room_id`. A reservation whose check-in date equals the previous reservation's check-out date should be allowed.

## 6. Test date and room status validation

- Set `check_out_date` equal to or earlier than `check_in_date`: expect `422`.
- Use a room with a non-`available` room status, non-`ready` housekeeping status, or inactive room type: expect `422`.
- Use an invalid date format or a past check-in date when creating: expect `422`.

## 7. Test Reservation CRUD

All requests below require the admin Bearer token:

| Action | Request |
| --- | --- |
| List reservations | `GET /api/admin/reservations` |
| View one | `GET /api/admin/reservations/{id}` |
| Update | `PUT /api/admin/reservations/{id}` |
| Delete | `DELETE /api/admin/reservations/{id}` |

For update, send the fields to change as JSON, for example:

```json
{
  "check_in_date": "2030-06-11",
  "check_out_date": "2030-06-14"
}
```

The API rechecks availability and recalculates the total price after an update.

## Common responses

- `200`: request succeeded.
- `201`: reservation created.
- `401`: missing or invalid Bearer token.
- `403`: authenticated account is not an admin.
- `404`: wrong URL/ID, or the deployed server does not yet have the latest code.
- `422`: invalid dates, unavailable room, or overlapping reservation.
- Database connection error: ensure MySQL is running and `.env` database settings are correct.
