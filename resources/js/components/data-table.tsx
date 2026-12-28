import { cn } from '@/lib/utils';
import { type ReactNode } from 'react';

export interface DataColumn<Row> {
    header: string;
    cell: (row: Row) => ReactNode;
    /** Right-align numbers so they are easy to compare. */
    numeric?: boolean;
}

interface DataTableProps<Row> {
    columns: DataColumn<Row>[];
    rows: Row[];
    rowKey: (row: Row) => string | number;
    /** Replaces the default phone layout, which lists each column under the first one. */
    mobileRow?: (row: Row) => ReactNode;
}

/** A table on larger screens and a list of cards on phones. */
export function DataTable<Row>({ columns, rows, rowKey, mobileRow }: DataTableProps<Row>) {
    const [titleColumn, ...detailColumns] = columns;

    return (
        <>
            <ul className="bg-card divide-y rounded-2xl border md:hidden">
                {rows.map((row) => (
                    <li key={rowKey(row)} className="p-4">
                        {mobileRow ? (
                            mobileRow(row)
                        ) : (
                            <>
                                <p className="mb-2 font-medium">{titleColumn.cell(row)}</p>
                                <dl className="space-y-1.5 text-sm">
                                    {detailColumns.map((column) => (
                                        <div key={column.header} className="flex items-baseline justify-between gap-4">
                                            <dt className="text-muted-foreground shrink-0">{column.header}</dt>
                                            <dd className={cn('min-w-0 text-right break-words', column.numeric && 'tabular-nums')}>
                                                {column.cell(row)}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </>
                        )}
                    </li>
                ))}
            </ul>

            <div className="bg-card hidden overflow-x-auto rounded-2xl border md:block">
                <table className="w-full text-left text-sm">
                    <thead className="text-muted-foreground border-b">
                        <tr>
                            {columns.map((column) => (
                                <th key={column.header} scope="col" className={cn('px-4 py-3 font-medium', column.numeric && 'text-right')}>
                                    {column.header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.map((row) => (
                            <tr key={rowKey(row)}>
                                {columns.map((column) => (
                                    <td
                                        key={column.header}
                                        className={cn('px-4 py-3', column.numeric && 'text-right whitespace-nowrap tabular-nums')}
                                    >
                                        {column.cell(row)}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}
