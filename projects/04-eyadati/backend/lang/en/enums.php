<?php

return [
    'role' => ['clinic_admin' => 'Clinic admin', 'receptionist' => 'Reception', 'doctor' => 'Doctor', 'patient' => 'Patient'],
    'appointment_source' => ['app' => 'App', 'web' => 'Booking link', 'phone' => 'Phone', 'walk_in' => 'Walk-in'],
    'appointment_status' => ['booked' => 'Booked', 'checked_in' => 'Checked in', 'in_progress' => 'In visit', 'done' => 'Done', 'no_show' => 'No-show', 'cancelled' => 'Cancelled'],
    'ticket_status' => ['waiting' => 'Waiting', 'called' => 'Called', 'serving' => 'In visit', 'done' => 'Done', 'skipped' => 'Skipped'],
    'ticket_kind' => ['appointment' => 'Appointment', 'walk_in' => 'Walk-in'],
    'exception_type' => ['day_off' => 'Day off', 'delay' => 'Delay', 'custom_hours' => 'Custom hours'],
    'weekday' => ['sat' => 'Saturday', 'sun' => 'Sunday', 'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday'],
];
