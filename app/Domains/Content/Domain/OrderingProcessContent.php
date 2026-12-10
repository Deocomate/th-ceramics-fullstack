<?php

namespace App\Domains\Content\Domain;

/**
 * Shape and defaults of the ordering-process page. A step has a title, a
 * description and optional branches; a branch has a title, a flow (stages
 * written in one line, separated by ">" or "→") and a description.
 */
final class OrderingProcessContent
{
    public const MAX_STEPS = 12;

    public const MAX_BRANCHES = 3;

    /** @return list<array{title: string, description: string, branches: list<array{title: string, flow: string, description: string}>}> */
    public static function defaultSteps(): array
    {
        return [
            [
                'title' => 'Bước 01 - Nắm bắt ý tưởng công trình',
                'description' => 'Chúng tôi sẽ nắm bắt ý tưởng công trình thông qua việc xem phác thảo bản vẽ công trình hoặc trao đổi, thương lượng trực tiếp với khách hàng.',
                'branches' => [],
            ],
            [
                'title' => 'Bước 02 - Tư vấn mẫu mã sản phẩm - Thiết kế sản phẩm mới',
                'description' => 'Từ việc lắng nghe nhu cầu và mong muốn của khách hàng, công ty sẽ tư vấn các phương án sản phẩm phù hợp với từng hiện trạng mặt bằng cụ thể.',
                'branches' => [],
            ],
            [
                'title' => 'Bước 03 - Lựa chọn sản phẩm',
                'description' => '',
                'branches' => [
                    [
                        'title' => 'Sản phẩm có sẵn',
                        'flow' => 'Chọn mẫu > Tư vấn màu sắc > Chốt kích thước',
                        'description' => 'Chúng tôi tư vấn lựa chọn các dòng sản phẩm sẵn có dựa trên phong cách kiến trúc và tông màu chủ đạo của công trình. Kích thước được tính toán kỹ lưỡng để phù hợp với diện tích thực tế và khối lượng cần thiết, giúp tối ưu chi phí và đảm bảo tiến độ bàn giao.',
                    ],
                    [
                        'title' => 'Sản phẩm mới',
                        'flow' => 'Làm cốt > Duyệt mẫu cốt > Thử men > Chốt mẫu',
                        'description' => 'Chúng tôi tiến hành triển khai làm mẫu mới với bước đầu tiên là làm cốt sản phẩm. Công đoạn làm cốt thông thường mất từ 7-10 ngày (tùy vào độ khó của sản phẩm). Sau khi khách hàng duyệt mẫu cốt, chúng tôi sẽ tiến hành thử màu men. Thời gian thử men và sản xuất mẫu mất thêm 7 ngày. Tổng thời gian sản xuất cho 1 mẫu mới là 15-20 ngày.',
                    ],
                ],
            ],
            [
                'title' => 'Bước 04 - Tiến hành làm hợp đồng',
                'description' => 'Hợp đồng được ký kết bởi hai bên sau khi đã thống nhất các điều khoản và khách hàng đã hài lòng với mẫu sản phẩm được duyệt.',
                'branches' => [],
            ],
            [
                'title' => 'Bước 05 - Nhận hàng và nghiệm thu',
                'description' => 'Sản phẩm được vận chuyển đến công trình theo phương thức hai bên đã thỏa thuận. Sau khi những sản phẩm cuối cùng được bàn giao, hai bên sẽ tiến hành nghiệm thu hợp đồng.',
                'branches' => [],
            ],
        ];
    }

    /**
     * Trim the submitted steps and drop empty rows, so the page never shows a
     * blank box.
     *
     * @param  array<int, mixed>  $steps
     * @return list<array{title: string, description: string, branches: list<array{title: string, flow: string, description: string}>}>
     */
    public static function normalize(array $steps): array
    {
        $result = [];
        foreach ($steps as $step) {
            if (! is_array($step)) {
                continue;
            }

            $branches = [];
            foreach ((array) ($step['branches'] ?? []) as $branch) {
                if (! is_array($branch)) {
                    continue;
                }
                $item = [
                    'title' => trim((string) ($branch['title'] ?? '')),
                    'flow' => trim((string) ($branch['flow'] ?? '')),
                    'description' => trim((string) ($branch['description'] ?? '')),
                ];
                if (implode('', $item) !== '') {
                    $branches[] = $item;
                }
            }

            $title = trim((string) ($step['title'] ?? ''));
            $description = trim((string) ($step['description'] ?? ''));
            if ($title === '' && $description === '' && $branches === []) {
                continue;
            }

            $result[] = ['title' => $title, 'description' => $description, 'branches' => $branches];
        }

        return $result;
    }

    /** @return list<string> */
    public static function flowStages(string $flow): array
    {
        $stages = preg_split('/\s*(?:→|->|>)\s*/u', $flow) ?: [];

        return array_values(array_filter(array_map('trim', $stages), fn (string $stage) => $stage !== ''));
    }
}
