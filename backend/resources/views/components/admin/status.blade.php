@props(['value' => true])

<x-admin.select name="is_active" label="Status" placeholder="" :options="['1' => 'Active', '0' => 'Inactive']" :value="(int) $value" />