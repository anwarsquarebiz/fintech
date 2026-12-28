import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    const { name } = usePage<SharedData>().props;

    return (
        <>
            <div className="bg-primary flex aspect-square size-8 items-center justify-center rounded-lg">
                <AppLogoIcon className="size-5 fill-white" />
            </div>
            <div className="ml-1 grid flex-1 text-left">
                <span className="truncate text-lg leading-tight font-semibold">{name}</span>
            </div>
        </>
    );
}
