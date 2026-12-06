-- Device registry migration adds hashed ESP32 credentials and live sensor status.
create table if not exists public.devices (
  id text primary key check (length(trim(id)) > 0),
  user_id uuid not null references auth.users (id) on delete cascade,
  room text not null check (length(trim(room)) > 0),
  token_hash text not null unique check (token_hash ~ '^[0-9a-f]{64}$'),
  enabled boolean not null default true,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index if not exists devices_user_created_idx
  on public.devices (user_id, created_at);

alter table public.devices enable row level security;
revoke all on public.devices from anon;
grant select, insert, update on public.devices to authenticated;
grant all on public.devices to service_role;

drop policy if exists "Users can view their own devices" on public.devices;
create policy "Users can view their own devices"
  on public.devices for select to authenticated
  using ((select auth.uid()) = user_id);

drop policy if exists "Users can add their own devices" on public.devices;
create policy "Users can add their own devices"
  on public.devices for insert to authenticated
  with check ((select auth.uid()) = user_id);

drop policy if exists "Users can update their own devices" on public.devices;
create policy "Users can update their own devices"
  on public.devices for update to authenticated
  using ((select auth.uid()) = user_id)
  with check ((select auth.uid()) = user_id);

-- The service role owns writes while each account may read only its own live status.
create table if not exists public.sensor_status (
  device_id text primary key check (length(trim(device_id)) > 0),
  user_id uuid not null references auth.users (id) on delete cascade,
  room text not null default '',
  reading double precision not null check (reading >= 0 and reading <= 4095),
  threshold double precision check (threshold is null or (threshold >= 0 and threshold <= 4095)),
  alarm boolean not null default false,
  observed_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create index if not exists sensor_status_user_updated_idx
  on public.sensor_status (user_id, updated_at desc);

alter table public.sensor_status enable row level security;
revoke all on public.sensor_status from anon, authenticated;
grant select on public.sensor_status to authenticated;
grant all on public.sensor_status to service_role;

drop policy if exists "Users can view their own sensor status" on public.sensor_status;
create policy "Users can view their own sensor status"
  on public.sensor_status for select to authenticated
  using ((select auth.uid()) = user_id);
