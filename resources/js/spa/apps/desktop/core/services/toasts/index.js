import { toast } from '@/kernel/services/liquid-glass/toast.js';
import { colibriSounds } from '@/kernel/services/sounds/index.js';

const toastSuccess = (message = '', duration = 5000) => {
    toast.success({ title: message, duration });
    
    try {
        colibriSounds.uiFeedback();
    } catch (error) {
        console.log(error);
    }
};

const toastError = (message = '', duration = 5000) => {
    toast.error({ title: message, duration });
    
    try {
        colibriSounds.uiFeedback();
    } catch (error) {
        console.log(error);
    }
};

export { toastSuccess, toastError };
