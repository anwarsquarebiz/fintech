import { Eye, EyeOff } from 'lucide-react';
import { ComponentProps, forwardRef, useState } from 'react';

import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

/** A password field with an eye button to show or hide what was typed. */
export const PasswordInput = forwardRef<HTMLInputElement, Omit<ComponentProps<'input'>, 'type'>>(({ className, ...props }, ref) => {
    const [isVisible, setIsVisible] = useState(false);
    const Icon = isVisible ? EyeOff : Eye;

    return (
        <div className={cn('relative', className)}>
            <Input
                {...props}
                ref={ref}
                type={isVisible ? 'text' : 'password'}
                autoCapitalize="none"
                autoCorrect="off"
                spellCheck={false}
                className="pr-12 [&::-ms-reveal]:hidden"
            />
            <button
                type="button"
                onClick={() => setIsVisible(!isVisible)}
                disabled={props.disabled}
                tabIndex={props.tabIndex}
                aria-label={isVisible ? 'Hide password' : 'Show password'}
                aria-controls={props.id}
                className={cn(
                    'hover:text-primary focus-visible:ring-ring absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-lg outline-hidden transition-colors focus-visible:ring-2 focus-visible:ring-inset disabled:pointer-events-none disabled:opacity-50',
                    isVisible ? 'text-primary' : 'text-muted-foreground',
                )}
            >
                <Icon className="size-5" aria-hidden="true" />
            </button>
        </div>
    );
});

PasswordInput.displayName = 'PasswordInput';
