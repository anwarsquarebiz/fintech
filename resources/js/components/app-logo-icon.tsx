import { SVGAttributes } from 'react';

/** Placeholder mark until the product has a name and logo. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect x="3" y="13" width="4.5" height="8" rx="1.25" />
            <rect x="9.75" y="8" width="4.5" height="13" rx="1.25" />
            <rect x="16.5" y="3" width="4.5" height="18" rx="1.25" />
        </svg>
    );
}
