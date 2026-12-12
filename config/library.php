<?php

return [
    'loan_days' => (int) env('LIBRARY_LOAN_DAYS', 14),
    'max_loans' => (int) env('LIBRARY_MAX_LOANS', 5),
    'max_reservations' => (int) env('LIBRARY_MAX_RESERVATIONS', 5),
    'max_renewals' => (int) env('LIBRARY_MAX_RENEWALS', 2),
    'fine_per_day' => (float) env('LIBRARY_FINE_PER_DAY', 0.50),
    'reservation_hold_days' => (int) env('LIBRARY_RESERVATION_HOLD_DAYS', 3),
];
