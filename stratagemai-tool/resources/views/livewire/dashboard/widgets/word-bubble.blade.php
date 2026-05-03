<div> 
    <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white border-bottom">
            <h6 class="card-title mb-0">{{ __('dashboard.key_entities_word_bubble') }}</h6>
        </div>
        <div class="card-body d-flex align-items-center justify-content-center p-2">
            @if(empty($words))
            <div class="text-center text-muted">{{ __('dashboard.no_key_entities_found') }}</div>
            @else
            <div id="word-bubble-container" class="w-100" style="min-height: 350px;">
                <svg id="wordBubble" width="100%" height="100%"></svg>
            </div>
            @endif
        </div>
    </div>
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Load D3 dynamically with error handling
            function loadD3() {
                return new Promise((resolve, reject) => {
                    if (window.d3) return resolve();

                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/d3@7';
                    script.onload = resolve;
                    script.onerror = () => reject(new Error('Failed to load D3.js'));
                    document.head.appendChild(script);
                });
            }

            function loadD3Cloud() {
                return new Promise((resolve, reject) => {
                    if (window.d3.layout && window.d3.layout.cloud) return resolve();

                    const script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/d3-cloud@1.2.5/build/d3.layout.cloud.js';
                    script.onload = resolve;
                    script.onerror = () => reject(new Error('Failed to load d3-cloud'));
                    document.head.appendChild(script);
                });
            }

            async function initializeWordBubble() {
                try {
                    // 1. Load required libraries
                    await loadD3();
                    await loadD3Cloud();

                    // 2. Verify container exists
                    const container = document.getElementById('word-bubble-container');
                    if (!container) {
                        return;
                    }

                    // 3. Get data from Livewire
                    const wordsData = @json($words);
                    if (!wordsData || Object.keys(wordsData).length === 0) {
                        return;
                    }


                    // 4. Set up SVG dimensions
                    const width = container.offsetWidth;
                    const height = container.offsetHeight;

                    const svg = d3.select("#wordBubble")
                        .attr("width", width)
                        .attr("height", height)
                        .attr("viewBox", `0 0 ${width} ${height}`)
                        .attr("preserveAspectRatio", "xMidYMid meet");

                    svg.selectAll("*").remove();

                    // 5. Process data
                    const maxCount = Math.max(...Object.values(wordsData));
                    const fontSizeScale = d3.scaleSqrt()
                        .domain([1, maxCount])
                        .range([12, 60]);

                    const words = Object.entries(wordsData).map(([text, count]) => ({
                        text: text,
                        size: fontSizeScale(count),
                        count: count
                    }));


                    // 6. Create layout
                    const layout = d3.layout.cloud()
                        .size([width, height])
                        .words(words)
                        .padding(5)
                        .rotate(() => ~~(Math.random() * 2) * 90)
                        .font("Impact")
                        .fontSize(d => d.size)
                        .on("end", draw);

                    layout.start();

                    // 7. Draw function
                    function draw(words) {
                        console.log('Drawing words:', words);

                        const g = svg.append("g")
                            .attr("transform", `translate(${width/2},${height/2})`);

                        g.selectAll("text")
                            .data(words)
                            .enter().append("text")
                            .style("font-size", d => `${d.size}px`)
                            .style("font-family", "Impact")
                            .style("fill", (d, i) => d3.interpolateCool(i / words.length))
                            .attr("text-anchor", "middle")
                            .attr("transform", d => `translate(${d.x},${d.y})rotate(${d.rotate})`)
                            .text(d => d.text)
                            .append("title")
                            .text(d => `${d.text}: ${d.count} mentions`);

                    }

                } catch (error) {
                    const container = document.getElementById('word-bubble-container');
                    if (container) {
                        container.innerHTML = '<div class="text-danger text-center">Error rendering word cloud</div>';
                    }
                }
            }

            // Initial render
            initializeWordBubble();

            // Livewire event listener
            Livewire.on('wordBubbleDataUpdated', (words) => {
                initializeWordBubble();
            });
        });
    </script>
    @endpush
</div>