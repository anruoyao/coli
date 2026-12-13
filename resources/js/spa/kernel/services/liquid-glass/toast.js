import { GlassToaster, toast } from '@glass/glass-toast.tsx';
import { mountGlassIsland } from './islands.js';

export { toast };

const ROOT_ID = 'colibri-liquid-glass-toaster';

export function installGlassToaster(options = {}) {
    let host = document.getElementById(ROOT_ID);
    if (!host) {
        host = document.createElement('div');
        host.id = ROOT_ID;
        document.body.append(host);
    }

    return mountGlassIsland(host, GlassToaster, {
        side: 'top',
        align: 'end',
        offset: 68,
        gather: false,
        maxVisible: 2,
        ...options,
    });
}
