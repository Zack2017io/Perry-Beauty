import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import Notifications from '@/components/Notifications';

createInertiaApp({
    strictMode: true,
    // Outside the pages, so a notification stays while the user moves on.
    withApp: (app) => (
        <>
            {app}
            <Notifications />
        </>
    ),
});
