<?php
// src/includes/newsletter.php
?>
<div class='flex flex-col items-center mx-4 my-36'>
    <!-- Title Section -->
    <div class='flex flex-col items-center mb-10'>
        <h2 class='text-3xl font-bold text-slate-800 tracking-tight text-center'>Join Newsletter</h2>
        <p class='max-w-lg text-center text-sm text-slate-500 mt-3'>
            Subscribe to get exclusive deals, new arrivals, and insider updates delivered straight 
            to your inbox every week.
        </p>
    </div>

    <!-- Newsletter Input -->
    <div class='flex bg-slate-100 text-sm p-1 rounded-full w-full max-w-xl my-4 border-2 border-white ring ring-slate-200 focus-within:ring-green-300 transition-all shadow-sm'>
        <input class='flex-1 pl-5 bg-transparent outline-none text-slate-700 placeholder:text-slate-400 font-medium' 
               type="email" 
               placeholder='Enter your email address' 
               required />
        <button class='font-bold bg-green-500 text-white px-10 py-4 rounded-full hover:scale-105 active:scale-95 transition-transform shadow-md hover:bg-green-600'>
            Get Updates
        </button>
    </div>
</div>
