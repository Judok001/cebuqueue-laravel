@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-500 bg-white text-gray-900 placeholder-gray-500 focus:border-emerald-700 focus:ring-emerald-700 dark:border-gray-500 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-400 dark:focus:border-emerald-400 dark:focus:ring-emerald-400 rounded-md shadow-sm']) }}>
